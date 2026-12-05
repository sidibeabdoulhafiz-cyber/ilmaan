<?php

namespace App\Actions\Briefs;

use App\Actions\Projects\CreateProjectFromBrief;
use App\Enums\BriefStatus;
use App\Enums\FieldType;
use App\Enums\QuoteStatus;
use App\Models\Brief;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BriefSubmitted;
use App\Support\BriefSummary;
use App\Support\DocumentNumber;
use App\Support\DynamicFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

/**
 * CDC 8.2 output: the brief is locked, the team is notified and a draft quote is opened from the chosen pack.
 * The project opens at the same time (CDC 8.2).
 */
class SubmitBrief
{
    public function __construct(private readonly CreateProjectFromBrief $createProject) {}

    public function __invoke(Brief $brief): Brief
    {
        if (! $brief->isEditable()) {
            return $brief;
        }

        $answers = $brief->answerMap();
        $questions = BriefSummary::visibleQuestions($brief, $answers)
            ->reject(fn ($q): bool => $q->fieldType() === FieldType::File);
        $attributes = $questions->mapWithKeys(fn ($q): array => [$q->name => $q->label])->all();
        Validator::make($answers, DynamicFields::rules($questions, $answers, $brief->entity_id), [], $attributes)->validate();

        $packQuestion = $questions->first(fn ($q): bool => $q->fieldType() === FieldType::Pack);
        $packAnswer = $packQuestion !== null ? ($answers[$packQuestion->name] ?? null) : null;

        DB::transaction(function () use ($brief, $packAnswer): void {
            $brief->forceFill(['status' => BriefStatus::Submitted, 'submitted_at' => now()])->save();
            if ($brief->pack_id === null && is_numeric($packAnswer)) {
                $brief->forceFill(['pack_id' => (int) $packAnswer])->save();
                $brief->load('pack');
            }

            $pack = $brief->pack;
            if ($pack !== null && $brief->quote_id === null) {
                $quote = Quote::query()->create([
                    'number' => DocumentNumber::next('quotes', 'DEV'),
                    'entity_id' => $brief->entity_id,
                    'user_id' => $brief->user_id,
                    'pack_id' => $pack->id,
                    'status' => QuoteStatus::Draft,
                ]);
                if ($pack->price !== null) {
                    QuoteLine::query()->create(['quote_id' => $quote->id, 'label' => 'Pack '.$pack->name, 'quantity' => 1, 'unit_price' => $pack->price]);
                    $quote->recalculate();
                }
                $brief->forceFill(['quote_id' => $quote->id])->save();
            }
        });

        Notification::send($this->team($brief), new BriefSubmitted($brief));
        ($this->createProject)($brief->refresh());

        return $brief;
    }

    /** @return Collection<int, User> */
    private function team(Brief $brief): Collection
    {
        $staff = User::permission('briefs.update')->get()
            ->filter(fn (User $u): bool => $u->isTeamMember() && $u->canAccessEntity($brief->entity_id));

        // Administrators always receive every brief too (owner, 05/12/2026).
        return $staff->merge(User::role(Role::ADMIN)->get())->unique('id')->values();
    }
}

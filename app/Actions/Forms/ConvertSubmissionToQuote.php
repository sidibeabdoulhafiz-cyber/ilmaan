<?php

namespace App\Actions\Forms;

use App\Enums\FieldType;
use App\Enums\QuoteStatus;
use App\Enums\SubmissionStatus;
use App\Models\FormSubmission;
use App\Models\Pack;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Role;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CDC 8.1 "conversion en un clic": finds or creates the client from the request email,
 * then opens a draft quote (with the chosen pack as first line when it has a price).
 */
class ConvertSubmissionToQuote
{
    public function __invoke(FormSubmission $submission): Quote
    {
        if ($submission->quote_id !== null) {
            /** @var Quote */
            return $submission->quote;
        }
        if ($submission->email === null) {
            throw ValidationException::withMessages(['email' => 'Cette demande ne contient pas d’email : impossible de créer le client.']);
        }

        return DB::transaction(function () use ($submission): Quote {
            $client = $this->client($submission);
            $packId = $this->answerOfType($submission, FieldType::Pack);
            $pack = is_numeric($packId) ? Pack::query()->where('entity_id', $submission->entity_id)->find((int) $packId) : null;

            $quote = Quote::query()->create([
                'number' => DocumentNumber::next('quotes', 'DEV'),
                'entity_id' => $submission->entity_id,
                'user_id' => $client->id,
                'pack_id' => $pack?->id,
                'status' => QuoteStatus::Draft,
                'notes' => null,
            ]);
            if ($pack !== null && $pack->price !== null) {
                QuoteLine::query()->create(['quote_id' => $quote->id, 'label' => 'Pack '.$pack->name, 'quantity' => 1, 'unit_price' => $pack->price]);
                $quote->recalculate();
            }

            $submission->forceFill(['quote_id' => $quote->id, 'user_id' => $client->id, 'status' => SubmissionStatus::InProgress])->save();

            return $quote;
        });
    }

    private function client(FormSubmission $submission): User
    {
        $existing = User::query()->where('email', $submission->email)->first();
        if ($existing !== null) {
            return $existing;
        }

        $name = $submission->answer('name') ?? $submission->answer('nom');
        $phone = Phone::normalize(is_string($p = $this->answerOfType($submission, FieldType::Phone)) ? $p : null);

        $user = User::query()->create([
            'name' => is_string($name) && $name !== '' ? mb_substr($name, 0, 120) : Str::before((string) $submission->email, '@'),
            'email' => $submission->email,
            'phone' => $phone !== null && ! User::query()->where('phone', $phone)->exists() ? $phone : null,
            // The client sets a password with "mot de passe oublié"; this one is never shown.
            'password' => Str::password(32),
        ]);
        $user->assignRole(Role::CLIENT);

        return $user;
    }

    private function answerOfType(FormSubmission $submission, FieldType $type): mixed
    {
        $field = $submission->form->fields->first(fn ($f): bool => $f->fieldType() === $type);

        return $field !== null ? $submission->answer($field->name) : null;
    }
}

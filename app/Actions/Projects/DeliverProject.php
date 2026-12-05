<?php

namespace App\Actions\Projects;

use App\Actions\Billing\IssueBalanceInvoice;
use App\Enums\ProjectStageKey;
use App\Enums\ProjectStatus;
use App\Enums\QuoteStatus;
use App\Models\Project;
use App\Models\Quote;
use App\Notifications\ProjectMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Final files by external link or private file; the client downloads them once the balance is paid (CDC 9.2). */
class DeliverProject
{
    public function __construct(private readonly CompleteStage $complete, private readonly IssueBalanceInvoice $issueBalance) {}

    /** @param  UploadedFile|string|null  $file  an upload, or a path on the private disk */
    public function __invoke(Project $project, UploadedFile|string|null $file = null, ?string $url = null): Project
    {
        $current = $project->load('stages')->currentStage();
        if ($current === null || $current->stage !== ProjectStageKey::Delivery) {
            throw ValidationException::withMessages(['delivery' => 'Toutes les étapes doivent être validées avant la livraison.']);
        }
        if ($file === '') {
            $file = null;
        }
        if ($file === null && ($url === null || $url === '')) {
            throw ValidationException::withMessages(['delivery' => 'Ajoutez un fichier ou un lien.']);
        }

        $attributes = ['delivery_url' => $file === null ? $url : null, 'status' => ProjectStatus::Delivered, 'delivered_at' => now()];
        if ($file instanceof UploadedFile) {
            $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'livraison';
            $attributes['delivery_path'] = $file->storeAs('project-deliveries/'.$project->id, $name.'-'.Str::random(8).'.'.$file->extension(), 'local');
        } elseif (is_string($file)) {
            $target = 'project-deliveries/'.$project->id.'/'.basename($file);
            Storage::disk('local')->move($file, $target);
            $attributes['delivery_path'] = $target;
        }
        $project->forceFill($attributes)->save();
        ($this->complete)($current);

        // The balance is invoiced with the delivery, so the client can pay it and download at once.
        $quote = $project->quote_id !== null ? Quote::query()->find($project->quote_id) : null;
        if ($quote !== null && $quote->status === QuoteStatus::Accepted && ! $project->isPaidUp()) {
            try {
                ($this->issueBalance)($quote);
            } catch (ValidationException) {
                // Already invoiced in full: nothing to add.
            }
        }

        $lines = [__('emails.delivered_line', ['title' => $project->title])];
        if (! $project->isPaidUp()) {
            $lines[] = __('emails.delivered_locked');
        }
        $project->client->notify(new ProjectMessage('delivered', __('emails.delivered_subject', ['number' => $project->number]), $lines, __('emails.delivered_action'), route('client.projects.show', $project)));

        return $project;
    }
}

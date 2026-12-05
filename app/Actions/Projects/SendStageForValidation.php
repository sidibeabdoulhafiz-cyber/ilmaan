<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStageKey;
use App\Enums\StageStatus;
use App\Models\ProjectStage;
use App\Notifications\ProjectMessage;
use App\Support\PreviewImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** The designer shares a light preview or an external link; the client gets a signed link to validate (CDC 9.2). */
class SendStageForValidation
{
    /** @param  UploadedFile|string|null  $preview  an upload, or a path on the private disk */
    public function __invoke(ProjectStage $stage, UploadedFile|string|null $preview = null, ?string $externalUrl = null, ?string $note = null, bool $notifyClient = true): string
    {
        if (in_array($stage->status, [StageStatus::Approved, StageStatus::Pending], true) || in_array($stage->stage, [ProjectStageKey::BriefValidated, ProjectStageKey::Delivery], true)) {
            throw ValidationException::withMessages(['stage' => 'Cette étape ne peut pas être envoyée au client.']);
        }

        $attributes = ['status' => StageStatus::AwaitingClient, 'sent_at' => now(), 'reminded_at' => null, 'note' => $note, 'external_url' => $externalUrl];
        if ($preview !== null && $preview !== '') {
            $old = $stage->preview_path;
            try {
                $attributes['preview_path'] = PreviewImage::store($preview, 'project-previews/'.$stage->project_id);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['preview' => $e->getMessage()]);
            }
            if ($old !== null) {
                Storage::disk('local')->delete($old);
            }
        }
        $stage->forceFill($attributes)->save();

        $url = $stage->validationUrl();
        if ($notifyClient) {
            $project = $stage->project;
            $project->client->notify(new ProjectMessage(
                'awaiting_client',
                __('emails.review_subject', ['stage' => $stage->label(), 'number' => $project->number]),
                [__('emails.review_line', ['stage' => $stage->label(), 'title' => $project->title]), __('emails.review_help')],
                __('emails.review_action'),
                $url,
            ));
        }

        return $url;
    }
}

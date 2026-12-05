<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStageKey;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Enums\TrackingMode;
use App\Models\Pack;
use App\Models\Project;
use App\Notifications\ProjectMessage;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Opens a project with the six Kanban stages (CDC 9.2); the first one starts at once. Pack values are the defaults. */
class CreateProject
{
    /**
     * @param  array{entity_id: int, user_id: int, title: string, pack_id?: int|null, quote_id?: int|null, brief_id?: int|null, tracking_mode?: string|null, revisions_included?: int|null, designer_id?: int|null, designer_name?: string|null}  $attributes
     */
    public function __invoke(array $attributes): Project
    {
        $pack = isset($attributes['pack_id']) ? Pack::query()->find($attributes['pack_id']) : null;

        $project = DB::transaction(function () use ($attributes, $pack): Project {
            $project = Project::query()->create([
                ...$attributes,
                'number' => DocumentNumber::next('projects', 'PRJ'),
                'status' => ProjectStatus::Active,
                'tracking_mode' => $attributes['tracking_mode'] ?? ($pack->tracking_mode ?? TrackingMode::LightPreview),
                'revisions_included' => $attributes['revisions_included'] ?? ($pack->revisions_included ?? 0),
                'due_on' => $pack?->delivery_days ? now()->addWeekdays($pack->delivery_days)->toDateString() : null,
            ]);
            // Without a brief there is nothing to validate: the project starts at research.
            $start = empty($attributes['brief_id']) ? 1 : 0;
            foreach (ProjectStageKey::cases() as $position => $key) {
                $project->stages()->create([
                    'stage' => $key,
                    'position' => $position,
                    'status' => match (true) {
                        $position < $start => StageStatus::Approved,
                        $position === $start => StageStatus::InProgress,
                        default => StageStatus::Pending,
                    },
                ]);
            }

            return $project;
        });

        Notification::send(ProjectTeam::of($project), new ProjectMessage(
            'created',
            __('emails.created_subject', ['number' => $project->number, 'title' => $project->title]),
            [__('emails.created_line', ['client' => $project->client->name, 'title' => $project->title]), __('emails.created_assign')],
            __('emails.open_project'),
            url('/admin/projects/'.$project->id),
        ));

        return $project;
    }
}

<?php

namespace App\Actions\Projects;

use App\Enums\BriefStatus;
use App\Enums\ProjectStageKey;
use App\Enums\StageStatus;
use App\Models\ProjectStage;

/** Closes a stage and starts the next one (internal stages, or after the client's approval). */
class CompleteStage
{
    public function __invoke(ProjectStage $stage): void
    {
        $stage->forceFill(['status' => StageStatus::Approved, 'decided_at' => now()])->save();

        // "Brief validated" is the brief's own validation: one click, whichever page it is made from.
        if ($stage->stage === ProjectStageKey::BriefValidated && $stage->project->brief !== null && $stage->project->brief->status === BriefStatus::Submitted) {
            $stage->project->brief->forceFill(['status' => BriefStatus::Validated, 'validated_at' => now()])->save();
        }

        $next = ProjectStage::query()->where('project_id', $stage->project_id)->where('position', '>', $stage->position)
            ->orderBy('position')->first();
        if ($next !== null && $next->status === StageStatus::Pending) {
            $next->forceFill(['status' => StageStatus::InProgress])->save();
        }
    }
}

<?php

namespace App\Actions\Projects;

use App\Enums\DecisionChannel;
use App\Enums\ProjectDecisionType;
use App\Enums\StageStatus;
use App\Models\ProjectDecision;
use App\Models\ProjectStage;
use App\Models\User;
use App\Notifications\ProjectMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** Keeps the decision with its date, author and channel, then moves the stage on (CDC 9.2 history). */
class RecordProjectDecision
{
    public function __construct(private readonly CompleteStage $complete) {}

    public function __invoke(ProjectStage $stage, ProjectDecisionType $type, DecisionChannel $channel, ?string $comment, string $authorName, ?User $author = null, ?User $recordedBy = null): ProjectDecision
    {
        $decision = DB::transaction(function () use ($stage, $type, $channel, $comment, $authorName, $author, $recordedBy): ProjectDecision {
            /** @var ProjectStage $locked */
            $locked = ProjectStage::query()->lockForUpdate()->findOrFail($stage->id);
            $allowed = in_array($channel, [DecisionChannel::Platform, DecisionChannel::Link], true)
                ? [StageStatus::AwaitingClient]
                : [StageStatus::AwaitingClient, StageStatus::InProgress, StageStatus::ChangesRequested];
            if (! in_array($locked->status, $allowed, true)) {
                throw ValidationException::withMessages(['decision' => 'Une réponse a déjà été enregistrée pour cette étape.']);
            }

            $decision = ProjectDecision::query()->create([
                'project_id' => $locked->project_id,
                'project_stage_id' => $locked->id,
                'decision' => $type,
                'channel' => $channel,
                'comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
                'author_id' => $author?->id,
                'author_name' => $authorName,
                'recorded_by' => $recordedBy?->id,
            ]);

            if ($type === ProjectDecisionType::Approved) {
                ($this->complete)($locked);
            } else {
                $locked->forceFill(['status' => StageStatus::ChangesRequested, 'decided_at' => now()])->save();
            }

            return $decision;
        });

        $project = $stage->project->refresh();
        $lines = [$authorName.' : '.$type->label().' — étape « '.$stage->label().' » ('.$channel->label().').'];
        if ($decision->comment !== null) {
            $lines[] = '« '.$decision->comment.' »';
        }
        if ($type->consumesRevision() && $project->revisionsUsed() > $project->revisions_included) {
            $lines[] = 'Attention : les révisions incluses dans le pack sont dépassées ('.$project->revisionsUsed().' / '.$project->revisions_included.').';
        }
        Notification::send(ProjectTeam::of($project), new ProjectMessage('decision', 'Projet '.$project->number.' : '.$type->label(), $lines, 'Ouvrir le projet', url('/admin/projects/'.$project->id)));

        return $decision;
    }
}

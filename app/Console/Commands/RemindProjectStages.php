<?php

namespace App\Console\Commands;

use App\Enums\StageStatus;
use App\Models\ProjectStage;
use App\Notifications\ProjectMessage;
use App\Support\EntitySettings;
use Illuminate\Console\Command;

/** CDC 6.3: the client is reminded of a stage waiting for their answer after N days (3 by default), once per period. */
class RemindProjectStages extends Command
{
    protected $signature = 'projects:remind';

    protected $description = 'Remind clients of project stages waiting for their answer';

    public function handle(): int
    {
        $sent = 0;
        ProjectStage::query()->where('status', StageStatus::AwaitingClient->value)->whereNotNull('sent_at')
            ->with('project.entity', 'project.client')->chunkById(100, function ($stages) use (&$sent): void {
                foreach ($stages as $stage) {
                    $days = max(1, (int) (new EntitySettings($stage->project->entity))->get('projects.reminder_days', 3));
                    $last = $stage->reminded_at ?? $stage->sent_at;
                    if ($last === null || $last->gt(now()->subDays($days))) {
                        continue;
                    }
                    $stage->project->client->notify(new ProjectMessage(
                        'reminder',
                        'Rappel : votre avis est attendu ('.$stage->project->number.')',
                        ['L’étape « '.$stage->label().' » de votre projet « '.$stage->project->title.' » attend toujours votre réponse.'],
                        'Voir et donner mon avis',
                        $stage->validationUrl(),
                    ));
                    $stage->forceFill(['reminded_at' => now()])->save();
                    $sent++;
                }
            });

        $this->info($sent.' rappel(s) envoyé(s).');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Notifications\ProjectMessage;
use App\Support\EntitySettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Q36 (CDC 9.2 "délai réglable"): final files kept on the server are deleted N days after delivery,
 * with a reminder to the client M days before. No delay set in the admin = files are kept.
 * External download links are never touched.
 */
class PurgeProjectDeliveries extends Command
{
    protected $signature = 'projects:purge-deliveries';

    protected $description = 'Remind clients, then delete final files after the retention delay set in the admin';

    public function handle(): int
    {
        $reminded = 0;
        $deleted = 0;
        Project::query()->whereNotNull('delivery_path')->whereNotNull('delivered_at')->with('entity', 'client')
            ->chunkById(100, function ($projects) use (&$reminded, &$deleted): void {
                foreach ($projects as $project) {
                    $settings = new EntitySettings($project->entity);
                    $days = (int) $settings->get('projects.delivery_retention_days', 0);
                    if ($days < 1 || $project->delivered_at === null) {
                        continue;
                    }
                    $deleteOn = $project->delivered_at->copy()->addDays($days);
                    if ($deleteOn->isPast()) {
                        Storage::disk('local')->delete((string) $project->delivery_path);
                        $project->forceFill(['delivery_path' => null])->save();
                        $deleted++;

                        continue;
                    }
                    $before = max(0, (int) $settings->get('projects.delivery_reminder_days', 7));
                    if ($before > 0 && $project->delivery_reminded_at === null && $deleteOn->copy()->subDays($before)->isPast()) {
                        $project->client->notify(new ProjectMessage(
                            'delivery_reminder',
                            __('emails.delivery_reminder_subject', ['number' => $project->number]),
                            [__('emails.delivery_reminder_line', ['title' => $project->title, 'date' => $deleteOn->format('d/m/Y')])],
                            __('emails.delivered_action'),
                            route('client.projects.show', $project),
                        ));
                        $project->forceFill(['delivery_reminded_at' => now()])->save();
                        $reminded++;
                    }
                }
            });

        $this->info($reminded.' rappel(s), '.$deleted.' fichier(s) supprimé(s).');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Support\EntitySettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** CDC 6.3 and 16: light previews are deleted N days after delivery (30 by default); decisions and comments stay. */
class PurgeProjectPreviews extends Command
{
    protected $signature = 'projects:purge-previews';

    protected $description = 'Delete project previews after the retention period that follows delivery';

    public function handle(): int
    {
        $count = 0;
        Project::query()->where('status', ProjectStatus::Delivered->value)->whereNotNull('delivered_at')
            ->whereHas('stages', fn ($query) => $query->whereNotNull('preview_path'))
            ->with('entity', 'stages')->chunkById(100, function ($projects) use (&$count): void {
                foreach ($projects as $project) {
                    $days = max(1, (int) (new EntitySettings($project->entity))->get('projects.preview_retention_days', 30));
                    if ($project->delivered_at === null || $project->delivered_at->gt(now()->subDays($days))) {
                        continue;
                    }
                    foreach ($project->stages as $stage) {
                        if ($stage->preview_path !== null) {
                            Storage::disk('local')->delete($stage->preview_path);
                            $stage->forceFill(['preview_path' => null])->save();
                            $count++;
                        }
                    }
                }
            });

        $this->info($count.' aperçu(s) supprimé(s).');

        return self::SUCCESS;
    }
}

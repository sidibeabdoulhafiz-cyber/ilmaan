<?php

namespace Database\Seeders;

use App\Actions\Projects\CompleteStage;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\SendStageForValidation;
use App\Models\Pack;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Notification;

/**
 * Local and staging demo only, run by hand: php artisan db:seed --class=DemoProjectSeeder.
 * One project for the demo client, waiting for their answer on the "creative directions" stage.
 */
class DemoProjectSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }
        $client = User::query()->where('email', 'client@ilmaan.test')->firstOrFail();
        if (Project::query()->where('user_id', $client->id)->exists()) {
            return;
        }

        Notification::fake();
        $pack = Pack::query()->where('slug', 'starter')->firstOrFail();
        $project = app(CreateProject::class)([
            'entity_id' => $pack->entity_id, 'user_id' => $client->id, 'title' => 'Logo (démo)', 'pack_id' => $pack->id,
            'designer_id' => User::query()->where('email', 'designer@ilmaan.test')->value('id'),
        ]);
        $stages = $project->stages()->get();
        app(CompleteStage::class)($stages[0]);
        app(CompleteStage::class)($stages[1]->refresh());
        app(SendStageForValidation::class)($stages[2]->refresh(), null, 'https://example.com/partage-demo', 'Trois pistes à découvrir : dites-nous laquelle vous préférez.', notifyClient: false);
    }
}

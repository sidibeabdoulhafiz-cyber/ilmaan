<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    public function getTitle(): string
    {
        /** @var Project $project */
        $project = $this->getRecord();

        return $project->number.' — '.$project->title;
    }

    private function refreshProject(): void
    {
        /** @var Project $project */
        $project = $this->getRecord();
        $project->refresh()->unsetRelations();
        $this->cacheSchema('infolist', null);
    }

    protected function getHeaderActions(): array
    {
        // After any action the page shows the project as it now is (stages, buttons), without a reload.
        $actions = array_map(fn (Action $action): Action => $action->after(fn () => $this->refreshProject()), ProjectResource::headerActions());

        return [...array_slice($actions, 0, 2), ActionGroup::make(array_slice($actions, 2))->label('Plus')->button()->color('gray')];
    }
}

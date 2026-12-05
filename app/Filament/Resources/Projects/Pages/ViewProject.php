<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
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

    protected function getHeaderActions(): array
    {
        $actions = ProjectResource::headerActions();

        return [...array_slice($actions, 0, 2), ActionGroup::make(array_slice($actions, 2))->label('Plus')->button()->color('gray')];
    }
}

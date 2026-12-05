<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Pages\ProjectBoard;
use App\Filament\Resources\Projects\ProjectResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')->label('Tableau')->icon(Heroicon::OutlinedViewColumns)->color('gray')->url(ProjectBoard::getUrl()),
            CreateAction::make(),
        ];
    }
}

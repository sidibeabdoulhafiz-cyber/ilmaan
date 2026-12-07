<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected ?string $subheading = 'Des pages composées de blocs : page d’offre, événement, présentation. Chaque enregistrement garde une version.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

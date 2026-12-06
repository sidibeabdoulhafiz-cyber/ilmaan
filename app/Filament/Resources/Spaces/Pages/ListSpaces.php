<?php

namespace App\Filament\Resources\Spaces\Pages;

use App\Filament\Resources\Spaces\SpaceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpaces extends ListRecords
{
    protected static string $resource = SpaceResource::class;

    protected ?string $subheading = 'Terrains, chambres, salles et services. Une belle photo de couverture et quelques photos font la différence.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

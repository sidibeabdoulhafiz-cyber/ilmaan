<?php

namespace App\Filament\Resources\LogoBandItems\Pages;

use App\Filament\Resources\LogoBandItems\LogoBandItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLogoBandItems extends ManageRecords
{
    protected static string $resource = LogoBandItemResource::class;

    protected ?string $subheading = 'Les logos défilent sur le site des entités choisies. Un logo ne s’affiche qu’avec l’accord de la marque et une fois publié.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

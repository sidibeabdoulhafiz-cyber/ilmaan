<?php

namespace App\Filament\Resources\PushMessages\Pages;

use App\Filament\Resources\PushMessages\PushMessageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPushMessages extends ListRecords
{
    protected static string $resource = PushMessageResource::class;

    protected ?string $subheading = 'Les clients activent les notifications sur leur téléphone après une commande, un brief ou une inscription, et choisissent leurs sujets dans leurs préférences. Les appareils qui ne les acceptent plus sont retirés automatiquement.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle notification')];
    }
}

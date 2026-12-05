<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRedirects extends ManageRecords
{
    protected static string $resource = RedirectResource::class;

    protected ?string $subheading = 'Quand une page change d’adresse, indiquez ici l’ancienne et la nouvelle : les visiteurs et Google sont renvoyés au bon endroit, et le référencement est conservé.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

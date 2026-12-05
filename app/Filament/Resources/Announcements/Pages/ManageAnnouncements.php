<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAnnouncements extends ManageRecords
{
    protected static string $resource = AnnouncementResource::class;

    protected ?string $subheading = 'Barre tout en haut, popup, bannière d’offre ou bandeau en bas sur mobile. Regardez l’aperçu mobile et ordinateur avant de publier.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

<?php

namespace App\Filament\Resources\MessageTemplates\Pages;

use App\Filament\Resources\MessageTemplates\MessageTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMessageTemplates extends ManageRecords
{
    protected static string $resource = MessageTemplateResource::class;

    protected ?string $subheading = 'Les emails liés aux commandes (codes, devis, reçus, livraisons) partent automatiquement ; ces modèles servent aux campagnes.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

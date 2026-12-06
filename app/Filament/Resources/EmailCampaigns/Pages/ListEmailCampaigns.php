<?php

namespace App\Filament\Resources\EmailCampaigns\Pages;

use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmailCampaigns extends ListRecords
{
    protected static string $resource = EmailCampaignResource::class;

    protected ?string $subheading = 'Seuls les contacts ayant accepté les messages les reçoivent ; chaque email contient un lien de désinscription. Le quota du jour, la part gardée pour les emails de commande, le plafond par contact et les heures calmes se règlent dans Entités → ILMAAN → Contenus du site → Emailing.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle campagne')];
    }
}

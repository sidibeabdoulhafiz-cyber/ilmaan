<?php

namespace App\Filament\Resources\PartnerTiers\Pages;

use App\Filament\Resources\PartnerTiers\PartnerTierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePartnerTiers extends ManageRecords
{
    protected static string $resource = PartnerTierResource::class;

    protected ?string $subheading = 'Un parrainage est validé quand le filleul a réglé sa première facture. Le partenaire voit son palier et sa progression vers le suivant.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

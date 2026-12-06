<?php

namespace App\Filament\Resources\PartnerProfiles\Pages;

use App\Filament\Resources\PartnerProfiles\PartnerProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePartnerProfiles extends ManageRecords
{
    protected static string $resource = PartnerProfileResource::class;

    protected ?string $subheading = 'Les demandes arrivent depuis l’espace client ou le formulaire « Partenariat ». Une fois validé, le partenaire voit son palier, ses résultats et les supports à partager.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter un partenaire')];
    }
}

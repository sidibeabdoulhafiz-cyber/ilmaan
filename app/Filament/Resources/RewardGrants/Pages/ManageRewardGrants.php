<?php

namespace App\Filament\Resources\RewardGrants\Pages;

use App\Filament\Resources\RewardGrants\RewardGrantResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRewardGrants extends ManageRecords
{
    protected static string $resource = RewardGrantResource::class;

    protected ?string $subheading = 'Les récompenses « à vérifier » attendent votre décision : montant au-dessus du seuil, plafond du jour atteint, ou même adresse de connexion qu’un autre filleul.';
}

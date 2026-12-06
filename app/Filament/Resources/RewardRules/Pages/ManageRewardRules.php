<?php

namespace App\Filament\Resources\RewardRules\Pages;

use App\Filament\Resources\RewardRules\RewardRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRewardRules extends ManageRecords
{
    protected static string $resource = RewardRuleResource::class;

    protected ?string $subheading = 'Une récompense naît au premier paiement complet du filleul et devient du crédit après le délai de sécurité. Le délai, le plafond par jour et le seuil de vérification se règlent dans Entités → ILMAAN → Contenus du site.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

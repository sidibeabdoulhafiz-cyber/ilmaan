<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCoupons extends ManageRecords
{
    protected static string $resource = CouponResource::class;

    protected ?string $subheading = 'Le client saisit le code sur son devis, ou l’ouvre avec un lien du site se terminant par ?promo=CODE. Toutes les conditions sont vérifiées avant l’acceptation.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

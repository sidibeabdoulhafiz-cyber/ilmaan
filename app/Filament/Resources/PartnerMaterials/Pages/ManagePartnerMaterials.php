<?php

namespace App\Filament\Resources\PartnerMaterials\Pages;

use App\Filament\Resources\PartnerMaterials\PartnerMaterialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePartnerMaterials extends ManageRecords
{
    protected static string $resource = PartnerMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

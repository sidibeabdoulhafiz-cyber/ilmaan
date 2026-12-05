<?php

namespace App\Filament\Resources\PackCategories\Pages;

use App\Filament\Resources\PackCategories\PackCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePackCategories extends ManageRecords
{
    protected static string $resource = PackCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

<?php

namespace App\Filament\Resources\Packs\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\Packs\PackResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePack extends CreateRecord
{
    protected static string $resource = PackResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CoverSection::store($data, null, 'packs');
    }
}

<?php

namespace App\Filament\Resources\DigitalProducts\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\DigitalProducts\DigitalProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDigitalProduct extends CreateRecord
{
    protected static string $resource = DigitalProductResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CoverSection::store($data, null, 'products');
    }
}

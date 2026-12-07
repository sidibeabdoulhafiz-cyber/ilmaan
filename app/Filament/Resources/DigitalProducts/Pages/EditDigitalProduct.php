<?php

namespace App\Filament\Resources\DigitalProducts\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\DigitalProducts\DigitalProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDigitalProduct extends EditRecord
{
    protected static string $resource = DigitalProductResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CoverSection::store($data, $this->getRecord(), 'products');
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

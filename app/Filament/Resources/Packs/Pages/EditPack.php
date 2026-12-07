<?php

namespace App\Filament\Resources\Packs\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\Packs\PackResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPack extends EditRecord
{
    protected static string $resource = PackResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CoverSection::store($data, $this->getRecord(), 'packs');
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

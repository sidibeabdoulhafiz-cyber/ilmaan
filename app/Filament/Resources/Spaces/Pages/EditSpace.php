<?php

namespace App\Filament\Resources\Spaces\Pages;

use App\Filament\Resources\Spaces\SpaceResource;
use App\Models\Space;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpace extends EditRecord
{
    protected static string $resource = SpaceResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        abort_unless(SpaceResource::user()->canAccessEntity((int) $data['entity_id']), 403);
        $space = $this->getRecord();

        return SpaceResource::prepare($data, $space instanceof Space ? $space : null);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

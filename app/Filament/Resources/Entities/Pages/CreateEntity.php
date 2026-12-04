<?php

namespace App\Filament\Resources\Entities\Pages;

use App\Filament\Resources\Entities\EntityResource;
use App\Models\AppSetting;
use App\Models\Entity;
use Filament\Resources\Pages\CreateRecord;

class CreateEntity extends CreateRecord
{
    protected static string $resource = EntityResource::class;

    // CDC 2.1: a new entity gets a default header, hero and footer, to complete afterwards.
    protected function afterCreate(): void
    {
        /** @var Entity $entity */
        $entity = $this->record;

        foreach ([
            'header' => ['logo_text' => $entity->name, 'menu' => []],
            'hero' => ['title' => $entity->name, 'text' => null],
            'footer' => ['about' => null, 'columns' => []],
            'theme' => [],
        ] as $key => $value) {
            AppSetting::query()->firstOrCreate(['entity_id' => $entity->id, 'key' => $key], ['group' => $key, 'value' => $value]);
        }
    }
}

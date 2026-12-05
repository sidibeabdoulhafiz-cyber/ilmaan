<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Actions\Projects\CreateProject as CreateProjectAction;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Entity;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** A project opened by hand (request received outside the brief): same rules as the automatic one. */
class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(Entity::query()->accessibleBy(ProjectResource::user())->whereKey($data['entity_id'])->exists(), 403);

        return app(CreateProjectAction::class)([
            'entity_id' => (int) $data['entity_id'],
            'user_id' => (int) $data['user_id'],
            'title' => (string) $data['title'],
            'pack_id' => isset($data['pack_id']) ? (int) $data['pack_id'] : null,
            'tracking_mode' => $data['tracking_mode'] ?? null,
            'revisions_included' => isset($data['revisions_included']) && $data['revisions_included'] !== '' ? (int) $data['revisions_included'] : null,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return ProjectResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}

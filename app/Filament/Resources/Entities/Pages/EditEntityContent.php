<?php

namespace App\Filament\Resources\Entities\Pages;

use App\Filament\Resources\Entities\EntityResource;
use App\Filament\Resources\Entities\Schemas\EntityContentForm;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * CDC 6: the site content of one entity (header, home, sections, footer, social links, SEO, colours, texts),
 * saved into its settings. Keys the form does not show are kept as they are.
 */
class EditEntityContent extends EditRecord
{
    protected static string $resource = EntityResource::class;

    protected static ?string $breadcrumb = 'Contenus du site';

    private const SITE_URL_PREFIX = '/media/site/';

    public function getTitle(): string|Htmlable
    {
        return 'Contenus du site — '.$this->entity()->name;
    }

    protected function authorizeAccess(): void
    {
        abort_unless($this->user()->can('settings.update') && $this->user()->canAccessEntity($this->entity()->id), 403);
    }

    public function form(Schema $schema): Schema
    {
        return EntityContentForm::configure($schema, $this->entity(), $this->canEditGroup());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $values = AppSetting::query()->where('entity_id', $this->entity()->id)
            ->whereIn('key', EntityContentForm::ENTITY_GROUPS)->pluck('value', 'key')->all();

        foreach (EntityContentForm::IMAGES as $path) {
            $url = Arr::get($values, $path);
            if (is_string($url) && str_starts_with($url, self::SITE_URL_PREFIX)) {
                Arr::set($values, $path, substr($url, strlen(self::SITE_URL_PREFIX)));
            }
        }

        if ($this->canEditGroup()) {
            $values['global'] = AppSetting::query()->whereNull('entity_id')
                ->whereIn('key', EntityContentForm::GLOBAL_GROUPS)->pluck('value', 'key')->all();
        }

        return $values;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        foreach (EntityContentForm::IMAGES as $path) {
            $file = Arr::get($data, $path);
            Arr::set($data, $path, is_string($file) && $file !== '' ? self::SITE_URL_PREFIX.$file : null);
        }

        DB::transaction(function () use ($data): void {
            foreach (EntityContentForm::ENTITY_GROUPS as $group) {
                if (array_key_exists($group, $data)) {
                    $this->store($this->entity()->id, $group, $data[$group]);
                }
            }
            if ($this->canEditGroup()) {
                foreach (EntityContentForm::GLOBAL_GROUPS as $group) {
                    if (array_key_exists($group, (array) ($data['global'] ?? []))) {
                        $this->store(null, $group, $data['global'][$group]);
                    }
                }
            }
        });

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Contenus enregistrés : le site est à jour.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Voir le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn (): string => url($this->entity()->publicPath()), shouldOpenInNewTab: true),
        ];
    }

    /** Shallow merge: the form's keys replace the stored ones, other keys (not in the form) are kept. */
    private function store(?int $entityId, string $group, mixed $value): void
    {
        $setting = AppSetting::query()->where('entity_id', $entityId)->where('key', $group)->first();
        $value = self::normalize($value);

        if (is_array($value) && is_array($setting?->value) && ! array_is_list($value)) {
            $value = array_replace($setting->value, $value);
        }

        if ($setting === null) {
            AppSetting::query()->create(['entity_id' => $entityId, 'key' => $group, 'group' => $group, 'value' => $value]);
        } else {
            $setting->update(['value' => $value]);
        }
    }

    /** Repeater items lose their internal keys, texts are trimmed, empty texts become null. */
    private static function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }
        if (! is_array($value)) {
            return $value;
        }

        $items = array_map(self::normalize(...), $value);
        $isRepeater = $items !== [] && collect(array_keys($items))->every(fn ($key): bool => is_string($key) && preg_match('/^[0-9a-f-]{36}$/', $key) === 1);

        return $isRepeater ? array_values($items) : $items;
    }

    private function canEditGroup(): bool
    {
        return $this->entity()->is_portal && $this->user()->accessibleEntityIds() === null;
    }

    private function entity(): Entity
    {
        /** @var Entity */
        return $this->getRecord();
    }

    private function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}

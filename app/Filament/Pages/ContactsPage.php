<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Every contact of the application on one screen: the group's (used by any entity that leaves a field empty)
 * and each entity's own. Stored in the "contacts" settings, global (entity_id null) for the group.
 *
 * @property-read Schema $form
 */
class ContactsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Contacts';

    protected static ?string $slug = 'contacts';

    protected string $view = 'filament.fee-settings';

    protected ?string $subheading = 'Email, téléphones, WhatsApp, adresse et horaires affichés sur le site, les pages légales et l’espace client. Un champ laissé vide reprend celui du groupe.';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return self::user()?->can('settings.update') ?? false;
    }

    public function mount(): void
    {
        $values = ['group' => $this->canEditGroup() ? (array) $this->stored(null) : []];
        foreach ($this->entities() as $entity) {
            $values['entity_'.$entity->id] = (array) $this->stored($entity->id);
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        if ($this->canEditGroup()) {
            $sections[] = Section::make('Groupe ILMAAN')->description('Contacts par défaut de toute l’application.')
                ->schema(self::fields('group'))->collapsible();
        }
        foreach ($this->entities() as $entity) {
            $sections[] = Section::make($entity->name)->schema(self::fields('entity_'.$entity->id))
                ->collapsible()->collapsed(count($sections) > 0);
        }

        return $schema->statePath('data')->components($sections);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            if ($this->canEditGroup()) {
                $this->store(null, (array) ($data['group'] ?? []));
            }
            foreach ($this->entities() as $entity) {
                $this->store($entity->id, (array) ($data['entity_'.$entity->id] ?? []));
            }
        });

        Notification::make()->title('Contacts enregistrés : le site est à jour.')->success()->send();
    }

    /** @return array<int, mixed> */
    private static function fields(string $prefix): array
    {
        return [
            Fieldset::make('Joindre')->columns(2)->schema([
                TextInput::make($prefix.'.email')->label('Email')->email()->maxLength(190),
                TextInput::make($prefix.'.whatsapp')->label('Numéro WhatsApp')->tel()->maxLength(30)->placeholder('+225 07 00 00 00 00'),
                TagsInput::make($prefix.'.phones')->label('Téléphones')->placeholder('Ajouter un numéro')->nestedRecursiveRules(['max:30', 'regex:/^\+?[0-9 .()-]{6,30}$/'])->columnSpanFull(),
            ]),
            Fieldset::make('Adresse et horaires (référencement local)')->columns(2)->schema([
                TextInput::make($prefix.'.address.street')->label('Rue, quartier')->maxLength(190),
                TextInput::make($prefix.'.address.city')->label('Ville')->maxLength(80)->placeholder('Abidjan'),
                TextInput::make($prefix.'.address.country')->label('Code pays')->maxLength(2)->placeholder('CI'),
                Select::make($prefix.'.hours.days')->label('Jours d’ouverture')->placeholder('Non renseigné')
                    ->options(['Mo-Fr' => 'Du lundi au vendredi', 'Mo-Sa' => 'Du lundi au samedi', 'Mo-Su' => 'Tous les jours']),
                Select::make($prefix.'.hours.opens')->label('Ouverture')->options(self::hours())->placeholder('—'),
                Select::make($prefix.'.hours.closes')->label('Fermeture')->options(self::hours())->placeholder('—'),
                TextInput::make($prefix.'.map_url')->label('Lien vers la carte')->url()->startsWith(['https://'])->maxLength(500)->columnSpanFull(),
            ]),
        ];
    }

    /** @return array<string, string> */
    private static function hours(): array
    {
        $hours = [];
        for ($minutes = 6 * 60; $minutes <= 22 * 60; $minutes += 30) {
            $hours[sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60)] = sprintf('%d h %02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $hours;
    }

    /** @param  array<string, mixed>  $value */
    private function store(?int $entityId, array $value): void
    {
        $setting = AppSetting::query()->where('entity_id', $entityId)->where('key', 'contacts')->first();
        // Keys this screen does not show are kept.
        $value = array_replace((array) $setting?->value, self::clean($value));

        if ($setting === null) {
            AppSetting::query()->create(['entity_id' => $entityId, 'key' => 'contacts', 'group' => 'contacts', 'value' => $value]);
        } else {
            $setting->update(['value' => $value]);
        }
    }

    /** Texts trimmed, empty texts null, phone lists without blanks. */
    private static function clean(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim($value) === '' ? null : trim($value);
        }
        if (! is_array($value)) {
            return $value;
        }
        $value = array_map(self::clean(...), $value);

        return array_is_list($value) ? array_values(array_filter($value, fn (mixed $item): bool => $item !== null)) : $value;
    }

    private function stored(?int $entityId): mixed
    {
        return AppSetting::query()->where('entity_id', $entityId)->where('key', 'contacts')->value('value');
    }

    /** @return Collection<int, Entity> */
    private function entities(): Collection
    {
        /** @var User $user */
        $user = self::user();

        return Entity::query()->accessibleBy($user)->where('is_portal', false)->orderBy('sort_order')->get();
    }

    /** The group contacts are shared by all entities: only staff who see every entity edit them. */
    private function canEditGroup(): bool
    {
        return self::user()?->accessibleEntityIds() === null;
    }

    private static function user(): ?User
    {
        /** @var User|null */
        return Auth::guard('staff')->user();
    }
}

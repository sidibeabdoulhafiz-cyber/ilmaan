<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\UiTextLoader;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Rewords the interface texts (sign-in pages, client space, emails, error pages) for the whole group.
 * An empty field keeps the original wording; the :words in a text are filled in automatically and must be kept.
 *
 * @property-read Schema $form
 */
class UiTextsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Groupe';

    protected static ?string $title = 'Textes de l’interface';

    protected static ?string $slug = 'textes-interface';

    protected string $view = 'filament.fee-settings';

    /** Admin titles of the language groups, in display order. */
    public const SECTIONS = [
        'auth_ui' => 'Connexion et inscription',
        'auth' => 'Messages de connexion',
        'passwords' => 'Mot de passe oublié',
        'client' => 'Espace client et lien de validation',
        'emails' => 'Emails',
        'errors' => 'Pages d’erreur',
    ];

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::guard('staff')->user();

        return $user !== null && $user->can('settings.update') && $user->accessibleEntityIds() === null;
    }

    public function mount(): void
    {
        $stored = AppSetting::query()->whereNull('entity_id')->where('key', UiTextLoader::SETTING_KEY)->value('value');
        $this->form->fill(is_array($stored) ? $stored : []);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (self::SECTIONS as $group => $title) {
            $fields = [];
            foreach (self::defaults($group) as $key => $default) {
                $field = mb_strlen($default) > 70 ? Textarea::make($group.'.'.$key)->rows(2) : TextInput::make($group.'.'.$key);
                $fields[] = $field->label(Str::limit($default, 90))->placeholder($default)->maxLength(500)
                    ->helperText(self::placeholders($default) === [] ? null : 'À garder tels quels : '.implode(', ', self::placeholders($default)))
                    ->rules([fn (): Closure => self::placeholderRule($default)]);
            }
            $sections[] = Section::make($title)->description('Laissez un champ vide pour garder le texte d’origine.')
                ->collapsible()->collapsed()->schema($fields);
        }

        return $schema->statePath('data')->components($sections);
    }

    public function save(): void
    {
        $values = [];
        foreach ($this->form->getState() as $group => $texts) {
            if (! array_key_exists($group, self::SECTIONS) || ! is_array($texts)) {
                continue;
            }
            $defaults = self::defaults($group);
            foreach ($texts as $key => $text) {
                $text = is_string($text) ? trim($text) : '';
                if ($text !== '' && isset($defaults[$key]) && $text !== $defaults[$key]) {
                    $values[$group][$key] = $text;
                }
            }
        }

        AppSetting::query()->updateOrCreate(
            ['entity_id' => null, 'key' => UiTextLoader::SETTING_KEY],
            ['group' => UiTextLoader::SETTING_KEY, 'value' => $values],
        );
        app('translator')->setLoaded([]);

        Notification::make()->title('Textes enregistrés')->success()->send();
    }

    /**
     * The original wording of a group, from the language files (never the reworded one).
     *
     * @return array<string, string>
     */
    public static function defaults(string $group): array
    {
        $lines = require lang_path('fr/'.$group.'.php');

        return array_filter($lines, is_string(...));
    }

    /** @return list<string> */
    private static function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/', $text, $matches);
        $found = array_unique($matches[0]);
        sort($found);

        return $found;
    }

    private static function placeholderRule(string $default): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($default): void {
            if (is_string($value) && trim($value) !== '' && self::placeholders($value) !== self::placeholders($default)) {
                $fail('Gardez exactement ces mots : '.(implode(', ', self::placeholders($default)) ?: 'aucun mot commençant par « : »').'.');
            }
        };
    }
}

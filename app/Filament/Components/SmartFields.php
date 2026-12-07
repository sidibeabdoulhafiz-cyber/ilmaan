<?php

namespace App\Filament\Components;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * D064: back-office fields guide the team as they type.
 *
 * Every text field gets an example placeholder, checks its value as soon as the team member leaves it,
 * and fields recognised by their name (email, phone, link, slug, percentage, amount…) get a server-side
 * format rule. A placeholder, rule or help text set on the field itself always wins.
 */
final class SmartFields
{
    public const PHONE_PATTERN = '/^\+?[0-9][0-9 .-]{7,19}$/';

    public const LINK_PATTERN = '~^(?:/|#|https?://|mailto:|tel:)\S*$~';

    public const PATH_PATTERN = '~^/\S*$~';

    /** @var array<string, string> */
    private const PLACEHOLDERS = [
        'title' => 'Saisissez un titre court et clair',
        'title_accent' => 'Ex. qui vous ressemble',
        'mobile_title' => 'Ex. Votre marque, en mieux',
        'slug' => 'ex. identite-visuelle',
        'tagline' => 'Ex. Le branding qui fait grandir votre marque',
        'lead' => 'Une ou deux phrases qui donnent envie de lire la suite',
        'intro' => 'Une ou deux phrases d’introduction',
        'description' => 'Décrivez en quelques phrases…',
        'summary' => 'Résumé en une ou deux phrases',
        'excerpt' => 'Résumé affiché dans la liste, en une ou deux phrases',
        'text' => 'Écrivez le texte ici…',
        'body' => 'Écrivez le texte ici…',
        'about' => 'Présentez-vous en quelques phrases…',
        'details' => 'Ajoutez les détails utiles…',
        'button_label' => 'Ex. Démarrer mon brief',
        'submit_label' => 'Ex. Envoyer ma demande',
        'cta' => 'Ex. Parler de mon projet',
        'url' => '/creative/brief ou https://…',
        'button_url' => '/creative/brief ou https://…',
        'to_url' => '/nouvelle-page ou https://…',
        'from_path' => '/ancienne-page',
        'website' => 'https://…',
        'external_url' => 'https://…',
        'access_url' => 'https://…',
        'meeting_url' => 'https://…',
        'email' => 'nom@exemple.com',
        'phone' => '+225 07 00 00 00 00',
        'whatsapp' => '+225 07 00 00 00 00',
        'code' => 'Ex. BIENVENUE10',
        'subject' => 'Ex. Votre demande a bien été reçue',
        'autoreply_subject' => 'Ex. Votre demande a bien été reçue',
        'message' => 'Écrivez le message…',
        'autoreply_body' => 'Ex. Merci, nous vous répondons sous 24 heures.',
        'confirmation_message' => 'Ex. Merci ! Votre demande est bien partie.',
        'success' => 'Ex. Merci ! Votre demande est bien partie.',
        'seo_title' => 'Ex. Création de logo à Abidjan | ILMAAN Creative',
        'seo_description' => 'Ex. Logo, charte graphique et identité visuelle pour votre marque, à Abidjan.',
        'alt' => 'Ex. Logo de la marque sur fond clair',
        'image_alt' => 'Ex. Logo de la marque sur fond clair',
        'cover_alt' => 'Ex. Logo de la marque sur fond clair',
        'caption' => 'Ex. Logo final et ses déclinaisons',
        'notes' => 'Précision utile pour l’équipe (facultatif)',
        'note' => 'Précision utile (facultatif)',
        'comment' => 'Ajoutez un commentaire…',
        'reason' => 'Expliquez la raison en une phrase',
        'question' => 'Ex. Quel est le nom de votre marque ?',
        'answer' => 'Écrivez la réponse…',
        'help' => 'Ex. Le nom tel qu’il apparaîtra sur le logo',
        'location' => 'Ex. Cocody, Abidjan',
        'client_name' => 'Ex. Aïcha Koné',
        'author_name' => 'Ex. Aïcha Koné',
        'designer_name' => 'Ex. Aïcha Koné',
        'sender_name' => 'Ex. ILMAAN Creative',
        'holder' => 'Ex. Aïcha Koné',
        'author_role' => 'Ex. Fondatrice, Maison Kéla',
        'organization' => 'Ex. Maison Kéla',
        'sector' => 'Ex. Restauration',
        'quote' => 'Ce que le client a dit, mot pour mot',
        'testimonial' => 'Ce que le client a dit, mot pour mot',
        'signature' => 'Ex. L’équipe ILMAAN',
        'duration_label' => 'Ex. 3 jours',
        'delivery_label' => 'Ex. 7 jours ouvrés',
        'volume_label' => 'Ex. 12 heures',
        'change_summary' => 'Ex. Mise à jour du délai de remboursement',
        'instructions' => 'Expliquez au client comment l’utiliser…',
        'access_instructions' => 'Expliquez au client comment y accéder…',
        'empty_text' => 'Ex. Aucun élément pour le moment',
        'search_placeholder' => 'Ex. Rechercher une réalisation',
        'logo_text' => 'Ex. ILMAAN',
        'perks' => 'Ex. Visuels exclusifs, commission majorée',
        'account' => 'Ex. 07 00 00 00 00',
        'number' => 'Ex. 07 00 00 00 00',
        'sort_order' => '0',
    ];

    /** @var array<string, string> Numeric examples by name ending. */
    private const NUMERIC_EXAMPLES = [
        'percent' => 'Ex. 10',
        'rate' => 'Ex. 2,5',
        'days' => 'Ex. 30',
        'minutes' => 'Ex. 10',
        'hours' => 'Ex. 24',
        'price' => 'Ex. 25000',
        'amount' => 'Ex. 25000',
        'fixed' => 'Ex. 100',
        'min' => 'Ex. 100',
        'step' => 'Ex. 500',
        'threshold' => 'Ex. 5000',
        'order' => '0',
    ];

    public static function register(): void
    {
        TextInput::configureUsing(function (TextInput $input): void {
            $name = self::baseName($input);

            $input->placeholder(fn (TextInput $component): ?string => self::placeholderFor($component, $name));
            self::validateOnBlur($input);
            self::applyNameRules($input, $name);
        });

        Textarea::configureUsing(function (Textarea $input): void {
            $name = self::baseName($input);

            $input->placeholder(self::PLACEHOLDERS[$name] ?? 'Écrivez ici…');
            self::validateOnBlur($input);
        });

        TagsInput::configureUsing(fn (TagsInput $input): TagsInput => $input->placeholder('Saisissez puis appuyez sur Entrée'));
    }

    /** The last segment of the field name: `seo.title` gives `title`. */
    private static function baseName(Field $field): string
    {
        return Str::afterLast($field->getName(), '.');
    }

    private static function placeholderFor(TextInput $component, string $name): ?string
    {
        if ($component->isPassword()) {
            return null;
        }

        if (isset(self::PLACEHOLDERS[$name])) {
            return self::PLACEHOLDERS[$name];
        }

        if ($component->isNumeric()) {
            foreach (self::NUMERIC_EXAMPLES as $ending => $example) {
                if (Str::endsWith($name, $ending) || Str::startsWith($name, $ending.'_')) {
                    return $example;
                }
            }

            return 'Ex. 10';
        }

        if (Str::endsWith($name, '_url')) {
            return 'https://…';
        }

        $label = trim(strip_tags((string) $component->getLabel()));

        return $label === '' ? null : $label.'…';
    }

    /** Shows a format error as soon as the field is left, not only on save. Empty fields wait for the save. */
    private static function validateOnBlur(Field $field): void
    {
        $field->live(onBlur: true)->afterStateUpdated(function (Component $livewire, Field $component, mixed $state): void {
            if (blank($state)) {
                return;
            }

            $path = $component->getStatePath();
            $messages = collect($component->getValidationMessages())
                ->mapWithKeys(fn (string $message, string $rule): array => [$path.'.'.$rule => $message])
                ->all();

            // The error is shown without stopping the request, so other fields sent with it are still saved in the form.
            try {
                $livewire->validateOnly($path, messages: $messages, attributes: [$path => $component->getValidationAttribute()]);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $key => $errors) {
                    $livewire->addError($key, $errors[0]);
                }
            }
        });
    }

    private static function applyNameRules(TextInput $input, string $name): void
    {
        match (true) {
            $name === 'email' || Str::endsWith($name, '_email') => $input->email(),
            in_array($name, ['phone', 'whatsapp'], true) || Str::endsWith($name, '_phone') => $input->tel()->regex(self::PHONE_PATTERN)
                ->validationMessages(['regex' => 'Numéro attendu, par exemple +225 07 00 00 00 00.']),
            $name === 'from_path' => $input->regex(self::PATH_PATTERN)
                ->validationMessages(['regex' => 'L’adresse commence par « / », par exemple /ancienne-page.']),
            $name === 'url' || $name === 'website' || Str::endsWith($name, '_url') => $input->regex(self::LINK_PATTERN)
                ->validationMessages(['regex' => 'Lien attendu : une page du site (/creative) ou une adresse complète (https://…).']),
            $name === 'slug' => $input->helperText('Lettres minuscules, chiffres et tirets, sans espace ni accent.')
                ->validationMessages(['regex' => 'Utilisez seulement des lettres minuscules, des chiffres et des tirets (ex. identite-visuelle).']),
            $name === 'sort_order' => $input->minValue(0)->helperText('Les plus petits nombres s’affichent en premier.'),
            $name === 'percent' || Str::endsWith($name, '_percent') => $input->minValue(0)->maxValue(100),
            Str::endsWith($name, ['_days', '_minutes', '_hours', '_amount', '_price', '_cap', '_limit', '_uses', '_downloads'])
                || in_array($name, ['price', 'amount', 'capacity', 'quantity'], true) => $input->minValue(0),
            default => null,
        };

        if (Str::endsWith($name, 'alt')) {
            $input->helperText('Décrivez ce que montre l’image : ce texte est lu aux personnes malvoyantes et aide le référencement.');
        }
    }
}

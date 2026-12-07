<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Entities\Schemas\EntityContentForm;
use App\Models\Entity;
use App\Models\Form;
use App\Models\PackCategory;
use App\Models\User;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * CDC 6: the blocks a page is built from — hero, text and image, services grid, packs and prices, portfolio,
 * testimonials, FAQ, call to action, form and counters. Each is rendered by resources/views/blocks/{type}.blade.php.
 */
final class PageBlocks
{
    /** @var array<int, string> */
    public const TYPES = ['hero', 'text_image', 'services', 'packs', 'portfolio', 'testimonials', 'faq', 'cta', 'form', 'counters'];

    public static function make(User $user): Builder
    {
        return Builder::make('blocks')->label('Contenu de la page')->blocks([
            Block::make('hero')->label('Grand titre (héros)')->icon(Heroicon::OutlinedSparkles)->maxItems(1)->schema([
                TextInput::make('title')->label('Titre')->required()->maxLength(140),
                Textarea::make('text')->label('Texte')->rows(2)->maxLength(400),
                ...self::image('Photo de fond (facultative)'),
                ...self::button(),
            ]),
            Block::make('text_image')->label('Texte et image')->icon(Heroicon::OutlinedPhoto)->schema([
                TextInput::make('title')->label('Titre')->maxLength(140),
                Textarea::make('text')->label('Texte')->rows(6)->maxLength(4000)->helperText('Une ligne vide sépare deux paragraphes.'),
                ...self::image('Image (facultative)'),
                Select::make('image_side')->label('Image')->options(['right' => 'À droite', 'left' => 'À gauche'])->default('right')->selectablePlaceholder(false),
                ...self::button(),
            ]),
            Block::make('services')->label('Grille de services')->icon(Heroicon::OutlinedSquares2x2)->schema([
                TextInput::make('title')->label('Titre')->maxLength(140),
                Textarea::make('lead')->label('Introduction')->rows(2)->maxLength(300),
                Repeater::make('items')->label('Services')->required()->minItems(1)->maxItems(9)->addActionLabel('Ajouter un service')
                    ->schema([
                        TextInput::make('title')->label('Nom')->required()->maxLength(80),
                        Textarea::make('text')->label('Description')->rows(2)->maxLength(300),
                    ])->columns(2),
            ]),
            Block::make('packs')->label('Packs et tarifs')->icon(Heroicon::OutlinedRectangleStack)->schema([
                Select::make('category_id')->label('Catégorie (facultative)')->placeholder('Tous les packs publiés de l’entité')
                    ->options(fn (): array => PackCategory::query()->whereIn('entity_id', Entity::query()->accessibleBy($user)->pluck('id'))
                        ->orderBy('sort_order')->pluck('name', 'id')->all()),
            ]),
            Block::make('portfolio')->label('Portfolio')->icon(Heroicon::OutlinedPhoto)->schema([
                Select::make('count')->label('Nombre de réalisations')->options([3 => '3', 6 => '6', 9 => '9'])->default(6)->selectablePlaceholder(false),
            ]),
            Block::make('testimonials')->label('Témoignages')->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->maxItems(1)->schema([
                Text::make('Affiche les témoignages publiés de l’entité (Contenus → Témoignages).'),
            ]),
            Block::make('faq')->label('Questions fréquentes')->icon(Heroicon::OutlinedQuestionMarkCircle)->maxItems(1)->schema([
                Text::make('Affiche les questions fréquentes de l’entité, avec leur recherche (Contenus du site → Questions fréquentes).'),
            ]),
            Block::make('cta')->label('Appel à l’action')->icon(Heroicon::OutlinedCursorArrowRays)->schema([
                TextInput::make('title')->label('Titre')->required()->maxLength(140),
                Textarea::make('text')->label('Texte')->rows(2)->maxLength(300),
                Grid::make(2)->schema([
                    TextInput::make('button_label')->label('Texte du bouton')->required()->maxLength(40),
                    TextInput::make('button_url')->label('Lien du bouton')->required()->maxLength(2048)->placeholder('/creative/brief')
                        ->rules([fn () => EntityContentForm::urlRule()]),
                ]),
                Select::make('tone')->label('Couleurs')->options(['dark' => 'Sombre', 'accent' => 'Couleur d’accent', 'light' => 'Clair'])->default('dark')->selectablePlaceholder(false),
            ]),
            Block::make('form')->label('Formulaire')->icon(Heroicon::OutlinedClipboardDocumentList)->schema([
                Select::make('form_id')->label('Formulaire')->required()->searchable()
                    ->options(fn (): array => Form::query()->active()->whereIn('entity_id', Entity::query()->accessibleBy($user)->pluck('id'))
                        ->orderBy('name')->pluck('name', 'id')->all())
                    ->helperText('Un formulaire actif de la même entité que la page (Demandes → Formulaires).'),
            ]),
            Block::make('counters')->label('Compteurs')->icon(Heroicon::OutlinedChartBar)->schema([
                TextInput::make('title')->label('Titre (facultatif)')->maxLength(140),
                Repeater::make('items')->label('Chiffres')->required()->minItems(1)->maxItems(6)->addActionLabel('Ajouter un chiffre')
                    ->schema([
                        TextInput::make('value')->label('Chiffre')->required()->maxLength(20)->placeholder('120+'),
                        TextInput::make('label')->label('Légende')->required()->maxLength(60)->placeholder('marques accompagnées'),
                    ])->columns(2)
                    ->helperText('Seulement des chiffres vrais et vérifiables.'),
            ]),
        ])->blockNumbers(false)->collapsible()->cloneable()->addActionLabel('Ajouter un bloc')->blockPickerColumns(2)->columnSpanFull();
    }

    /** @return array<int, FileUpload|TextInput> */
    private static function image(string $label): array
    {
        return [
            FileUpload::make('image')->label($label)->image()->disk('site')->directory('pages')->visibility('public')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)
                ->imageResizeMode('contain')->imageResizeUpscale(false)->imageResizeTargetWidth('2000')->imageResizeTargetHeight('2000'),
            TextInput::make('image_alt')->label('Description de l’image')->maxLength(200)
                ->required(fn (Get $get): bool => filled($get('image'))),
        ];
    }

    /** @return array<int, Grid> */
    private static function button(): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make('button_label')->label('Texte du bouton (facultatif)')->maxLength(40),
                TextInput::make('button_url')->label('Lien du bouton')->maxLength(2048)->placeholder('/creative/brief')
                    ->required(fn (Get $get): bool => filled($get('button_label')))
                    ->rules([fn () => EntityContentForm::urlRule()]),
            ]),
        ];
    }
}

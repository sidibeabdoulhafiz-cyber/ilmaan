<?php

namespace App\Filament\Components;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/** CDC 5: per-page search tags, editable, with generated defaults when left empty. */
final class SeoSection
{
    public static function make(string $titleDefault, string $descriptionDefault): Section
    {
        return Section::make('Référencement')->collapsed()->schema([
            TextInput::make('seo_title')->label('Titre pour les moteurs de recherche')->maxLength(70)
                ->live(debounce: 400)->hint(fn (?string $state): string => mb_strlen((string) $state).' / 70')
                ->helperText('70 caractères au plus. Vide : '.$titleDefault.'.'),
            Textarea::make('seo_description')->label('Description pour les moteurs de recherche')->rows(2)->maxLength(160)
                ->live(debounce: 400)->hint(fn (?string $state): string => mb_strlen((string) $state).' / 160')
                ->helperText('160 caractères au plus. Vide : '.$descriptionDefault.'.'),
        ]);
    }
}

<?php

namespace App\Filament\Components;

use App\Support\ImageConversions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The cover image of a public offer (course, pack, product): one upload turned into light WebP sizes, with a required description.
 * The model uses HasCoverImage and has the cover_* columns.
 */
final class CoverSection
{
    public static function make(string $description): Section
    {
        return Section::make('Image de couverture')->columns(2)->description($description)->schema([
            FileUpload::make('cover_upload')->label(fn (?Model $record): string => filled($record?->getAttribute('cover_path')) ? 'Remplacer l’image' : 'Image')
                ->image()->disk('local')->directory('cover-uploads')->visibility('private')->maxSize(10240)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->dehydrated(true)
                ->helperText('Format paysage (16:9 idéalement), 1 600 px de large ou plus. Convertie automatiquement en plusieurs tailles légères.'),
            TextInput::make('cover_alt')->label('Description de l’image (obligatoire)')->maxLength(200)
                ->required(fn (Get $get, ?Model $record): bool => filled($get('cover_upload')) || filled($record?->getAttribute('cover_path')))
                ->helperText('Ce que montre l’image, pour les personnes malvoyantes et les moteurs de recherche.'),
        ]);
    }

    /**
     * Turns an uploaded cover into the WebP set and fills the cover columns; the previous set is deleted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function store(array $data, ?Model $record, string $directory): array
    {
        $upload = $data['cover_upload'] ?? null;
        unset($data['cover_upload']);
        if (is_array($upload)) {
            $upload = reset($upload) ?: null;
        }
        if (! is_string($upload) || $upload === '') {
            return $data;
        }
        try {
            $cover = ImageConversions::store($upload, $directory);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['data.cover_upload' => $e->getMessage()]);
        }
        if ($record !== null && method_exists($record, 'forgetCover')) {
            $record->forgetCover();
        }

        return [...$data, 'cover_path' => $cover['path'], 'cover_sizes' => $cover['sizes'], 'cover_width' => $cover['width'],
            'cover_height' => $cover['height'], 'cover_placeholder' => $cover['placeholder']];
    }
}

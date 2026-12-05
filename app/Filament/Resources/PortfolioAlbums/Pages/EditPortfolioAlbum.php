<?php

namespace App\Filament\Resources\PortfolioAlbums\Pages;

use App\Actions\Portfolio\AddPortfolioImages;
use App\Filament\Resources\PortfolioAlbums\PortfolioAlbumResource;
use App\Filament\Resources\PortfolioItems\PortfolioItemResource;
use App\Models\PortfolioAlbum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class EditPortfolioAlbum extends EditRecord
{
    protected static string $resource = PortfolioAlbumResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var PortfolioAlbum $album */
        $album = $this->getRecord();

        return $album->item->title.' — '.$album->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Téléverser des images')->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(fn (): bool => PortfolioItemResource::user()->can('update', $this->album()->item))
                ->modalDescription('Glissez plusieurs images, dans l’ordre voulu. Elles sont converties en WebP (480, 1 200 et 2 000 px), sans métadonnées. Ajoutez ensuite le texte alternatif de chacune.')
                ->schema([
                    FileUpload::make('images')->label('Images (JPG, PNG ou WebP)')->multiple()->reorderable()->image()
                        ->disk('local')->directory('portfolio-uploads')->visibility('private')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(20480)->maxFiles(30)->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $created = app(AddPortfolioImages::class)($this->album(), array_values((array) $data['images']));
                        Notification::make()->success()->title(count($created).' image(s) ajoutée(s). Renseignez leur texte alternatif.')->send();
                    } catch (ValidationException $e) {
                        Notification::make()->warning()->title('Certaines images n’ont pas été ajoutées')->body((string) collect($e->errors())->flatten()->first())->persistent()->send();
                    }
                }),
            Action::make('back')->label('Retour à la réalisation')->icon(Heroicon::OutlinedArrowLeft)->color('gray')
                ->url(fn (): string => PortfolioItemResource::getUrl('edit', ['record' => $this->album()->portfolio_item_id])),
        ];
    }

    private function album(): PortfolioAlbum
    {
        /** @var PortfolioAlbum */
        return $this->getRecord();
    }
}

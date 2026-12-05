<?php

namespace App\Filament\Resources\PortfolioAlbums\RelationManagers;

use App\Models\PortfolioAlbum;
use App\Models\PortfolioImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

/** Drag to reorder, alt text and caption edited in place, choice of the cover. */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Images';

    protected static ?string $modelLabel = 'image';

    public function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('preview')->label('')->state(fn (PortfolioImage $record): string => $record->url(480))->imageHeight(72),
                TextInputColumn::make('alt')->label('Texte alternatif (obligatoire)')->rules(['required', 'string', 'max:255']),
                TextInputColumn::make('caption')->label('Légende')->rules(['nullable', 'string', 'max:255']),
            ])
            ->recordActions([
                Action::make('cover')->label('Couverture')->icon(Heroicon::OutlinedStar)
                    ->color(fn (PortfolioImage $record): string => $this->album()->item->cover_image_id === $record->id ? 'warning' : 'gray')
                    ->action(function (PortfolioImage $record): void {
                        $this->album()->item->forceFill(['cover_image_id' => $record->id])->save();
                        Notification::make()->success()->title('Image de couverture choisie.')->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    private function album(): PortfolioAlbum
    {
        /** @var PortfolioAlbum */
        return $this->getOwnerRecord();
    }
}

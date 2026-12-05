<?php

namespace App\Filament\Resources\PortfolioItems\RelationManagers;

use App\Enums\AlbumLayout;
use App\Filament\Resources\PortfolioAlbums\PortfolioAlbumResource;
use App\Models\PortfolioAlbum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AlbumsRelationManager extends RelationManager
{
    protected static string $relationship = 'albums';

    protected static ?string $title = 'Albums';

    protected static ?string $modelLabel = 'album';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titre')->required()->maxLength(120),
            Select::make('layout')->label('Présentation')->options(AlbumLayout::options())->required()->default(AlbumLayout::Mosaic->value),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->label('Titre'),
                TextColumn::make('layout')->label('Présentation')->formatStateUsing(fn (AlbumLayout $state): string => $state->label()),
                TextColumn::make('images_count')->label('Images')->counts('images'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                Action::make('images')->label('Images')->icon(Heroicon::OutlinedPhoto)
                    ->url(fn (PortfolioAlbum $record): string => PortfolioAlbumResource::getUrl('edit', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}

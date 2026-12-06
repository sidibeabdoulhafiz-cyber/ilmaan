<?php

namespace App\Filament\Resources\Spaces\RelationManagers;

use App\Actions\Sawa\AddSpaceImages;
use App\Models\Space;
use App\Models\SpaceImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The photo gallery of a space: added by several at once, ordered by dragging, each with its description. */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Photos';

    protected static ?string $modelLabel = 'photo';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('alt')->label('Description (obligatoire pour l’afficher)')->required()->maxLength(200)
                ->helperText('Ce que montre la photo : « Salle dressée pour un mariage de 150 invités ».'),
            TextInput::make('caption')->label('Légende (facultatif)')->maxLength(160),
        ])->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->description('Les photos sans description restent cachées sur le site.')
            ->columns([
                ImageColumn::make('preview')->label('')->state(fn (SpaceImage $record): string => $record->url(480))->imageHeight(64),
                TextColumn::make('alt')->label('Description')->placeholder('À écrire')->wrap(),
                TextColumn::make('caption')->label('Légende')->placeholder('—'),
            ])
            ->headerActions([
                Action::make('upload')->label('Ajouter des photos')->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        FileUpload::make('photos')->label('Photos')->multiple()->reorderable()->maxFiles(30)->image()
                            ->disk('local')->directory('space-uploads')->visibility('private')->maxSize(10240)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->required()
                            ->helperText('Jusqu’à 30 photos de 10 Mo. Elles sont allégées automatiquement.'),
                    ])
                    ->action(function (array $data, AddSpaceImages $add): void {
                        /** @var Space $space */
                        $space = $this->getOwnerRecord();
                        $created = $add($space, array_values((array) $data['photos']));
                        Notification::make()->success()->title(count($created).' photo(s) ajoutée(s) : écrivez leur description.')->send();
                    }),
            ])
            ->recordActions([EditAction::make()->label('Décrire'), DeleteAction::make()]);
    }
}

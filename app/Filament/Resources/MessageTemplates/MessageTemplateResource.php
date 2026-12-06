<?php

namespace App\Filament\Resources\MessageTemplates;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\MessageTemplates\Pages\ManageMessageTemplates;
use App\Models\MessageTemplate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** CDC 13: reusable messages, copied into a campaign. */
class MessageTemplateResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Communication';

    protected static ?string $modelLabel = 'modèle de message';

    protected static ?string $pluralModelLabel = 'modèles de message';

    protected static ?string $navigationLabel = 'Modèles de message';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(120),
            TextInput::make('subject')->label('Objet')->required()->maxLength(190),
            MarkdownEditor::make('body')->label('Texte')->required()->maxLength(20000)
                ->toolbarButtons([['bold', 'italic', 'link'], ['heading', 'bulletList', 'orderedList'], ['undo', 'redo']])
                ->helperText('Variables : {{prenom}}, {{nom}}.'),
            TextInput::make('button_label')->label('Texte du bouton (facultatif)')->maxLength(60),
            TextInput::make('button_url')->label('Lien du bouton')->url()->maxLength(2048)->requiredWith('button_label'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nom')->weight('bold')->searchable(),
                TextColumn::make('subject')->label('Objet'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessageTemplates::route('/')];
    }
}

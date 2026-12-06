<?php

namespace App\Filament\Resources\PartnerMaterials;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PartnerMaterials\Pages\ManagePartnerMaterials;
use App\Models\PartnerMaterial;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** CDC 11.3: visuals for partners to download and share, with a suggested text. */
class PartnerMaterialResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PartnerMaterial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'support à partager';

    protected static ?string $pluralModelLabel = 'supports à partager';

    protected static ?string $navigationLabel = 'Supports à partager';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titre')->required()->maxLength(120),
            FileUpload::make('image_path')->label('Visuel')->required()->image()
                ->disk('site')->directory(PartnerMaterial::UPLOADS)->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(4096),
            Textarea::make('caption')->label('Texte proposé avec le visuel')->rows(3)->maxLength(500)
                ->helperText('Le lien du partenaire est ajouté à la fin quand il partage sur WhatsApp.'),
            TextInput::make('sort_order')->label('Ordre')->integer()->minValue(0)->default(0),
            Toggle::make('is_published')->label('Visible des partenaires')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image_path')->label('Visuel')->disk('site'),
                TextColumn::make('title')->label('Titre')->weight('bold'),
                IconColumn::make('is_published')->label('Visible')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartnerMaterials::route('/')];
    }
}

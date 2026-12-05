<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Redirect;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** CDC 5: redirects from old addresses; also created automatically when a pack or case study changes address. */
class RedirectResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'redirection';

    protected static ?string $navigationLabel = 'Pages déplacées (SEO)';

    protected static ?string $pluralModelLabel = 'pages déplacées (SEO)';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from_path')->label('Ancienne adresse')->required()->maxLength(255)
                ->placeholder('/ancienne-page')->regex('#^/[^\s?#]*$#')
                ->unique(ignoreRecord: true)
                ->helperText('Chemin commençant par « / », sans domaine. S’applique seulement si aucune page n’existe à cette adresse.'),
            TextInput::make('to_url')->label('Nouvelle adresse')->required()->maxLength(2048)
                ->placeholder('/creative/portfolio')
                ->rules([
                    fn (callable $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $value = (string) $value;
                        if (! str_starts_with($value, '/') && ! str_starts_with($value, 'https://')) {
                            $fail('Indiquez un chemin commençant par « / » ou une adresse en https://.');
                        } elseif (Redirect::normalizePath($value) === Redirect::normalizePath((string) $get('from_path')) && str_starts_with($value, '/')) {
                            $fail('La nouvelle adresse doit être différente de l’ancienne.');
                        }
                    },
                ]),
            Select::make('status_code')->label('Type')->required()->default(301)
                ->options([301 => 'Définitive (301)', 302 => 'Temporaire (302)']),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('from_path')->label('Ancienne adresse')->searchable(),
                TextColumn::make('to_url')->label('Nouvelle adresse')->searchable()->limit(60),
                TextColumn::make('status_code')->label('Type'),
                TextColumn::make('hits')->label('Utilisations')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label('Dernière utilisation')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }
}

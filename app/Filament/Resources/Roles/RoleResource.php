<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\Role;
use App\Support\Permissions;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;
use UnitEnum;

/** CDC 3.1: roles created by the administrator, permission matrix and entity scope. */
class RoleResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Accès';

    protected static ?string $modelLabel = 'rôle';

    protected static ?string $pluralModelLabel = 'rôles';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rôle')->columns(2)->schema([
                TextInput::make('label')->label('Nom affiché')->placeholder('Ex. Designer')->required()->maxLength(120),
                TextInput::make('name')->label('Identifiant')->required()->maxLength(60)
                    ->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord: true)->placeholder('ex. designer')->helperText('Nom technique, unique : lettres minuscules, chiffres et tirets.'),
                Toggle::make('is_team')->label('Accès au back-office (double authentification obligatoire)'),
                Toggle::make('all_entities')->label('Toutes les entités')->helperText('Activé : ce rôle voit les données de toutes les entités. Sinon, cochez ci-dessous les entités autorisées.')->live(),
            ]),
            Section::make('Entités autorisées')->schema([
                CheckboxList::make('entities')->hiddenLabel()
                    ->relationship('entities', 'name')
                    ->hidden(fn (Get $get): bool => (bool) $get('all_entities'))
                    ->columns(3),
            ]),
            Section::make('Permissions')->description('Action × ressource.')->schema([
                CheckboxList::make('permissions')->hiddenLabel()
                    ->relationship('permissions', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Permission $record): string => self::permissionLabel($record->name))
                    ->columns(3)
                    ->bulkToggleable(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Rôle')->searchable(),
                IconColumn::make('is_team')->label('Équipe')->boolean(),
                IconColumn::make('all_entities')->label('Toutes entités')->boolean(),
                TextColumn::make('entities.name')->label('Entités')->badge(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function permissionLabel(string $name): string
    {
        [$resource, $action] = array_pad(explode('.', $name, 2), 2, '');

        return (Permissions::RESOURCES[$resource] ?? $resource).' — '.(Permissions::ACTION_LABELS[$action] ?? $action);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}

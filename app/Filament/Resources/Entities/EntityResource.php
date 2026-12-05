<?php

namespace App\Filament\Resources\Entities;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Entities\Pages\CreateEntity;
use App\Filament\Resources\Entities\Pages\EditEntity;
use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Filament\Resources\Entities\Pages\ListEntities;
use App\Filament\Resources\Entities\Schemas\EntityForm;
use App\Filament\Resources\Entities\Tables\EntitiesTable;
use App\Models\Entity;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EntityResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Entity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Groupe';

    protected static ?string $modelLabel = 'entité';

    protected static ?string $pluralModelLabel = 'entités';

    public static function form(Schema $schema): Schema
    {
        return EntityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntitiesTable::configure($table);
    }

    /** @return Builder<Entity> */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();

        return Entity::query()->accessibleBy($user); // CDC 3.1 entity scope
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntities::route('/'),
            'create' => CreateEntity::route('/create'),
            'edit' => EditEntity::route('/{record}/edit'),
            'content' => EditEntityContent::route('/{record}/contenus'),
        ];
    }
}

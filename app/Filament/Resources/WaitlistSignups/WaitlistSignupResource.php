<?php

namespace App\Filament\Resources\WaitlistSignups;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\WaitlistSignups\Pages\ListWaitlistSignups;
use App\Models\User;
use App\Models\WaitlistSignup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class WaitlistSignupResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = WaitlistSignup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Groupe';

    protected static ?string $modelLabel = 'inscription';

    protected static ?string $pluralModelLabel = 'listes d’attente';

    protected static ?string $navigationLabel = 'Listes d’attente';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('entity.name')->label('Entité'),
            TextColumn::make('email')->label('Email')->searchable(),
            TextColumn::make('created_at')->label('Inscrit le')->dateTime('d/m/Y H:i'),
        ]);
    }

    /** @return Builder<WaitlistSignup> */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();
        $ids = $user->accessibleEntityIds();

        return WaitlistSignup::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    public static function getPages(): array
    {
        return ['index' => ListWaitlistSignups::route('/')];
    }
}

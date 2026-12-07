<?php

namespace App\Filament\Resources\Spaces\RelationManagers;

use App\Models\SpaceClosure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Dates when the space cannot be booked: they show as taken on the public calendar. */
class ClosuresRelationManager extends RelationManager
{
    protected static string $relationship = 'closures';

    protected static ?string $title = 'Dates fermées';

    protected static ?string $modelLabel = 'période fermée';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DateTimePicker::make('starts_at')->label('Du')->seconds(false)->required(),
            DateTimePicker::make('ends_at')->label('Au')->seconds(false)->required()->after('starts_at'),
            TextInput::make('reason')->label('Motif (interne)')->maxLength(120)->placeholder('Travaux, réservation hors ligne…'),
        ])->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('starts_at')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('ends_at', '>', now()->subDays(30)))
            ->description('Les réservations confirmées bloquent déjà leurs dates : ajoutez ici les autres indisponibilités.')
            ->columns([
                TextColumn::make('starts_at')->label('Du')->dateTime('d/m/Y H:i'),
                TextColumn::make('ends_at')->label('Au')->dateTime('d/m/Y H:i'),
                TextColumn::make('reason')->label('Motif')->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->recordTitle(fn (SpaceClosure $record): string => $record->starts_at->format('d/m/Y'));
    }
}

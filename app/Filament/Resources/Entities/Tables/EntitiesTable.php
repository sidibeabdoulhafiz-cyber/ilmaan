<?php

namespace App\Filament\Resources\Entities\Tables;

use App\Enums\EntityStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EntitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('slug')->label('Adresse')->formatStateUsing(fn (string $state) => '/'.$state),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (EntityStatus $state) => $state->label()),
                IconColumn::make('is_portal')->label('Portail')->boolean(),
                TextColumn::make('sort_order')->label('Ordre')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}

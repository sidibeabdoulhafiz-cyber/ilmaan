<?php

namespace App\Filament\Resources\Entities\Tables;

use App\Enums\EntityStatus;
use App\Filament\Resources\Entities\EntityResource;
use App\Models\Entity;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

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
                IconColumn::make('is_portal')->label('Site du groupe')->boolean(),
                TextColumn::make('sort_order')->label('Ordre dans le menu')->sortable(),
            ])
            ->recordActions([
                Action::make('content')->label('Contenus du site')->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Entity $record): string => EntityResource::getUrl('content', ['record' => $record]))
                    ->visible(fn (Entity $record): bool => self::canEditContent($record)),
                EditAction::make(),
            ]);
    }

    private static function canEditContent(Entity $entity): bool
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();

        return $user->can('settings.update') && $user->canAccessEntity($entity->id);
    }
}

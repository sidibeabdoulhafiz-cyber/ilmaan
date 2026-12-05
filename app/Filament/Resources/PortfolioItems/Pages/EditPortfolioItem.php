<?php

namespace App\Filament\Resources\PortfolioItems\Pages;

use App\Filament\Resources\PortfolioItems\PortfolioItemResource;
use App\Models\Entity;
use App\Models\PortfolioItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPortfolioItem extends EditRecord
{
    protected static string $resource = PortfolioItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PortfolioItemResource::publishAction(),
            Action::make('open')->label('Voir en ligne')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn (PortfolioItem $record): bool => $record->isPublished())
                ->url(fn (PortfolioItem $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        abort_unless(Entity::query()->accessibleBy(PortfolioItemResource::user())->whereKey($data['entity_id'])->exists(), 403);

        return $data;
    }
}

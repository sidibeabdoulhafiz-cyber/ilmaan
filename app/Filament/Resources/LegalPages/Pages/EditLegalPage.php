<?php

namespace App\Filament\Resources\LegalPages\Pages;

use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Models\LegalPage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditLegalPage extends EditRecord
{
    protected static string $resource = LegalPageResource::class;

    public function getTitle(): string
    {
        /** @var LegalPage $page */
        $page = $this->getRecord();

        return $page->label().($page->entity ? ' — '.$page->entity->name : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Voir en ligne')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn (LegalPage $record): string => LegalPage::urlFor($record->key, $record->entity), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}

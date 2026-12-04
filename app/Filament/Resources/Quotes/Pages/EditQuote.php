<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    protected function afterSave(): void
    {
        /** @var Quote $quote */
        $quote = $this->getRecord();
        $quote->recalculate();
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

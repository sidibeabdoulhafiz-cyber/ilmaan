<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Enums\QuoteStatus;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use App\Support\DocumentNumber;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateQuote extends CreateRecord
{
    protected static string $resource = QuoteResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(fn (): Quote => Quote::query()->create([
            ...$data,
            'number' => DocumentNumber::next('quotes', 'DEV'),
            'status' => QuoteStatus::Draft,
            'total' => 0,
        ]));
    }

    protected function afterCreate(): void
    {
        /** @var Quote $quote */
        $quote = $this->getRecord();
        $quote->recalculate();
    }
}

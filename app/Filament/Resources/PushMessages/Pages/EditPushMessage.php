<?php

namespace App\Filament\Resources\PushMessages\Pages;

use App\Filament\Resources\PushMessages\PushMessageResource;
use App\Models\PushMessage;
use Filament\Resources\Pages\EditRecord;

class EditPushMessage extends EditRecord
{
    protected static string $resource = PushMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $campaign = $this->getRecord();
        abort_unless($campaign instanceof PushMessage && $campaign->isEditable(), 403); // a notification already sent is kept as sent
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

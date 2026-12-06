<?php

namespace App\Filament\Resources\EmailCampaigns\Pages;

use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use App\Models\EmailCampaign;
use Filament\Resources\Pages\EditRecord;

class EditEmailCampaign extends EditRecord
{
    protected static string $resource = EmailCampaignResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $campaign = $this->getRecord();
        abort_unless($campaign instanceof EmailCampaign && $campaign->isEditable(), 403); // a campaign already sent is kept as sent
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

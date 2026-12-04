<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Resources\Pages\ViewRecord;

class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        /** @var FormSubmission $record */
        $record = $this->getRecord();

        return [
            FormSubmissionResource::convertAction(),
            FormSubmissionResource::followUpAction(),
            ...FormSubmissionResource::fileActions($record),
        ];
    }
}

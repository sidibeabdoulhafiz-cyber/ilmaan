<?php

namespace App\Filament\Resources\Briefs\Pages;

use App\Filament\Resources\Briefs\BriefResource;
use App\Models\Brief;
use App\Support\BriefSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewBrief extends ViewRecord
{
    protected static string $resource = BriefResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BriefResource::validateAction(),
            Action::make('pdf')->label('Synthèse PDF')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function (): StreamedResponse {
                    /** @var Brief $brief */
                    $brief = $this->getRecord();
                    $brief->load('template', 'client', 'entity', 'pack');
                    $pdf = Pdf::loadView('pdf.brief', ['brief' => $brief, 'summary' => BriefSummary::sections($brief)])->output();

                    return response()->streamDownload(fn () => print ($pdf), 'brief-'.$brief->id.'.pdf');
                }),
        ];
    }
}

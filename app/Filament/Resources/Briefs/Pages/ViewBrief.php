<?php

namespace App\Filament\Resources\Briefs\Pages;

use App\Actions\Projects\PostProjectComment;
use App\Filament\Resources\Briefs\BriefResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Brief;
use App\Models\Project;
use App\Models\User;
use App\Support\BriefSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewBrief extends ViewRecord
{
    protected static string $resource = BriefResource::class;

    public function getTitle(): string
    {
        /** @var Brief $brief */
        $brief = $this->getRecord();

        return 'Brief '.$brief->template->name.' — '.$brief->client->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            // The admin answers the brief straight away: the message lands in the project thread and the client is emailed.
            Action::make('reply')->label('Répondre au client')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->visible(fn (): bool => ($project = $this->project()) !== null && $this->staff()->can('comment', $project))
                ->schema([
                    Textarea::make('body')->label('Votre réponse')->required()->rows(5)->maxLength(3000),
                ])
                ->action(function (array $data, PostProjectComment $post): void {
                    $project = $this->project();
                    abort_if($project === null || ! $this->staff()->can('comment', $project), 403);
                    $post($project, $this->staff(), (string) $data['body'], fromTeam: true);
                    Notification::make()->title('Réponse envoyée au client.')->success()->send();
                }),
            Action::make('project')->label('Ouvrir le projet')->icon(Heroicon::OutlinedFolderOpen)->color('gray')
                ->visible(fn (): bool => $this->project() !== null)
                ->url(fn (): ?string => ($project = $this->project()) !== null ? ProjectResource::getUrl('view', ['record' => $project]) : null),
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

    private function project(): ?Project
    {
        return Project::query()->where('brief_id', $this->getRecord()->getKey())->first();
    }

    private function staff(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }
}

<?php

namespace App\Filament\Resources\CourseSessions\Pages;

use App\Actions\Academy\IssueCertificates;
use App\Filament\Resources\CourseSessions\CourseSessionResource;
use App\Models\CourseSession;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ViewCourseSession extends ViewRecord
{
    protected static string $resource = CourseSessionResource::class;

    public function getTitle(): string
    {
        /** @var CourseSession $session */
        $session = $this->getRecord();

        return $session->course->title.' — '.$session->starts_at->copy()->setTimezone($session->timezone)->format('d/m/Y');
    }

    protected function getHeaderActions(): array
    {
        /** @var CourseSession $session */
        $session = $this->getRecord();

        return [
            // CDC 9.3: materials handed out in the participant space (confirmed participants only).
            Action::make('materials')->label('Supports')->icon(Heroicon::OutlinedPaperClip)->color('gray')
                ->visible(fn (): bool => Gate::allows('run', $session))
                ->fillForm(fn (): array => ['materials' => $session->materials ?? []])
                ->schema([
                    FileUpload::make('materials')->label('Fichiers remis aux participants (PDF, présentations, zip)')->multiple()->reorderable()
                        ->disk('local')->directory('academy-materials')->visibility('private')->maxSize(51200)->maxFiles(20)
                        ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        // A short random prefix keeps names unique; the participant sees the readable part.
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::lower(Str::random(8)).'-'
                            .Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$file->getClientOriginalExtension()),
                ])
                ->action(function (array $data) use ($session): void {
                    $session->forceFill(['materials' => array_values($data['materials'] ?? [])])->save();
                    Notification::make()->title('Supports enregistrés.')->success()->send();
                }),
            Action::make('certificates')->label('Délivrer les certificats')->icon(Heroicon::OutlinedCheckBadge)
                ->visible(fn (): bool => Gate::allows('update', $session) && $session->ends_at->isPast())
                ->requiresConfirmation()
                ->modalDescription('Un certificat pour chaque participant confirmé et marqué présent, envoyé par email. Ceux déjà délivrés ne changent pas.')
                ->action(function (IssueCertificates $issue) use ($session): void {
                    $count = $issue($session);
                    Notification::make()->title($count > 0 ? $count.' certificat(s) délivré(s).' : 'Aucun nouveau certificat : marquez d’abord les présences.')
                        ->color($count > 0 ? 'success' : 'warning')->send();
                }),
            EditAction::make(),
        ];
    }
}

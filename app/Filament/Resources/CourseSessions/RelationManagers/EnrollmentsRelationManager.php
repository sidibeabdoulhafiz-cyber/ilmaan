<?php

namespace App\Filament\Resources\CourseSessions\RelationManagers;

use App\Enums\EnrollmentStatus;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Evaluation;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Participants of a session: attendance, satisfaction answers (with their summary) and certificates. */
class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Participants';

    protected static ?string $modelLabel = 'inscription';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        /** @var CourseSession $session */
        $session = $this->getOwnerRecord();

        return $table->defaultSort('created_at')
            ->modifyQueryUsing(fn ($query) => $query->with('participant', 'evaluation', 'certificate'))
            ->description(fn (): ?string => self::satisfaction($session))
            ->columns([
                TextColumn::make('participant.name')->label('Participant')->searchable()
                    ->description(fn (Enrollment $record): string => trim($record->participant->email.' '.($record->participant->phone ?? ''))),
                TextColumn::make('organization')->label('Organisation')->placeholder('—')
                    ->description(fn (Enrollment $record): ?string => $record->seats > 1 ? $record->seats.' places' : null),
                TextColumn::make('status')->label('Inscription')->badge()->formatStateUsing(fn (EnrollmentStatus $state): string => $state->label())
                    ->color(fn (EnrollmentStatus $state): string => match ($state) {
                        EnrollmentStatus::Confirmed => 'success',
                        EnrollmentStatus::Pending => 'warning',
                        EnrollmentStatus::Cancelled => 'danger',
                    }),
                ToggleColumn::make('present')->label('Présent')
                    ->getStateUsing(fn (Enrollment $record): bool => $record->attended_at !== null)
                    ->updateStateUsing(function (Enrollment $record, bool $state): bool {
                        Gate::authorize('update', $record);
                        $record->forceFill(['attended_at' => $state ? ($record->attended_at ?? now()) : null])->save();

                        return $state;
                    })
                    ->disabled(fn (Enrollment $record): bool => ! $record->isConfirmed() || Gate::denies('update', $record)),
                TextColumn::make('evaluation.rating')->label('Note')->placeholder('—')->suffix(' / 5')
                    ->description(fn (Enrollment $record): ?string => $record->evaluation?->comment !== null ? str($record->evaluation->comment)->limit(80)->toString() : null)
                    ->wrap(),
                TextColumn::make('certificate.number')->label('Certificat')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('cancel')->label('Annuler')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Pending && Gate::allows('update', $session))
                    ->requiresConfirmation()->modalDescription('La place est libérée. Une facture déjà payée n’est pas concernée.')
                    ->action(fn (Enrollment $record) => $record->forceFill(['status' => EnrollmentStatus::Cancelled])->save()),
            ]);
    }

    /** CDC 9.3: summary of the satisfaction forms of the session. */
    private static function satisfaction(CourseSession $session): ?string
    {
        $answers = Evaluation::query()->whereIn('enrollment_id', $session->enrollments()->select('id'))->get(['rating', 'would_recommend']);
        if ($answers->isEmpty()) {
            return null;
        }
        $recommend = $answers->whereNotNull('would_recommend');

        return 'Satisfaction : '.number_format((float) $answers->avg('rating'), 1, ',', ' ').' / 5 sur '.$answers->count().' réponse(s)'
            .($recommend->isNotEmpty() ? ' · '.round($recommend->where('would_recommend', true)->count() / $recommend->count() * 100).' % la recommandent' : '');
    }
}

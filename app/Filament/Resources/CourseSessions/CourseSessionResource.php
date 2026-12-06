<?php

namespace App\Filament\Resources\CourseSessions;

use App\Enums\SessionMode;
use App\Enums\SessionStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\CourseSessions\Pages\CreateCourseSession;
use App\Filament\Resources\CourseSessions\Pages\EditCourseSession;
use App\Filament\Resources\CourseSessions\Pages\ListCourseSessions;
use App\Filament\Resources\CourseSessions\Pages\ViewCourseSession;
use App\Filament\Resources\CourseSessions\RelationManagers\EnrollmentsRelationManager;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use DateTimeZone;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use UnitEnum;

/**
 * CDC 9.3: dated sessions of the Academy courses, with their participants, attendance,
 * materials, satisfaction answers and certificates. A trainer only sees their own sessions.
 */
class CourseSessionResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = CourseSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Academy';

    protected static ?string $modelLabel = 'session';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Session')->columns(2)->schema([
                Select::make('course_id')->label('Formation')->required()->searchable()
                    ->options(fn () => self::courses()->pluck('title', 'id'))
                    ->rule(fn () => Rule::in(self::courses()->pluck('id')->all())),
                Select::make('trainer_id')->label('Formateur')->searchable()
                    ->options(fn () => User::query()->whereHas('roles', fn (Builder $q) => $q->where('is_team', true))->orderBy('name')->pluck('name', 'id'))
                    ->helperText('Il voit cette session, ses participants et marque les présences.'),
                Select::make('timezone')->label('Fuseau horaire')->required()->searchable()->live()
                    ->options(fn () => collect(DateTimeZone::listIdentifiers())->mapWithKeys(fn (string $tz) => [$tz => $tz]))
                    ->default('Africa/Abidjan')
                    ->helperText('Les horaires ci-dessous et sur le site sont dans ce fuseau.'),
                Select::make('mode')->label('Format')->options(SessionMode::options())->default(SessionMode::Online->value)->required()->live(),
                DateTimePicker::make('starts_at')->label('Début')->required()->seconds(false)
                    ->timezone(fn (callable $get): string => (string) ($get('timezone') ?: 'Africa/Abidjan')),
                DateTimePicker::make('ends_at')->label('Fin')->required()->seconds(false)->after('starts_at')
                    ->timezone(fn (callable $get): string => (string) ($get('timezone') ?: 'Africa/Abidjan')),
                TextInput::make('meeting_url')->label('Lien de visioconférence')->url()->maxLength(255)
                    ->helperText('Visible seulement par les participants confirmés, dans leur espace.'),
                TextInput::make('location')->label('Lieu')->maxLength(200)
                    ->required(fn (callable $get): bool => $get('mode') === SessionMode::Onsite->value),
            ]),
            Section::make('Places et prix')->columns(3)->schema([
                TextInput::make('capacity')->label('Places')->integer()->minValue(1)->helperText('Vide : sans limite.'),
                TextInput::make('price')->label('Prix par participant (FCFA)')->integer()->minValue(0)
                    ->helperText('Vide : le prix de la formation.'),
                Select::make('status')->label('Statut')->options(SessionStatus::options())->default(SessionStatus::Scheduled->value)->required(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextEntry::make('course.title')->label('Formation'),
                TextEntry::make('when')->label('Date')->state(fn (CourseSession $record): string => $record->when()),
                TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (SessionStatus $state): string => $state->label()),
                TextEntry::make('mode')->label('Format')->formatStateUsing(fn (SessionMode $state): string => $state->label()),
                TextEntry::make('location')->label('Lieu')->placeholder('—'),
                TextEntry::make('meeting_url')->label('Lien de visioconférence')->placeholder('—')->url(fn (CourseSession $record): ?string => $record->meeting_url, true),
                TextEntry::make('trainer.name')->label('Formateur')->placeholder('—'),
                TextEntry::make('seats')->label('Places')->state(fn (CourseSession $record): string => $record->seatsTaken().($record->capacity ? ' / '.$record->capacity : '')),
                TextEntry::make('price')->label('Prix par participant')->state(fn (CourseSession $record): string => $record->seatPrice() === null ? 'Sur demande' : Money::fcfa($record->seatPrice())),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('course.title')->label('Formation')->searchable(),
                TextColumn::make('starts_at')->label('Date')->sortable()
                    ->formatStateUsing(fn (CourseSession $record): string => $record->starts_at->copy()->setTimezone($record->timezone)->format('d/m/Y H:i').' ('.$record->starts_at->copy()->setTimezone($record->timezone)->format('T').')'),
                TextColumn::make('trainer.name')->label('Formateur')->placeholder('—'),
                TextColumn::make('seats')->label('Inscrits')->state(fn (CourseSession $record): string => $record->seatsTaken().($record->capacity ? ' / '.$record->capacity : '')),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (SessionStatus $state): string => $state->label())
                    ->color(fn (SessionStatus $state): string => match ($state) {
                        SessionStatus::Scheduled => 'info',
                        SessionStatus::Completed => 'success',
                        SessionStatus::Cancelled => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(SessionStatus::options()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    /** @return Builder<CourseSession> */
    public static function getEloquentQuery(): Builder
    {
        $user = self::user();
        if (! $user->can('courses.view')) {
            return CourseSession::query()->where('trainer_id', $user->id);
        }
        $ids = $user->accessibleEntityIds();

        return CourseSession::query()->when($ids !== null, fn (Builder $q) => $q->whereHas('course', fn (Builder $c) => $c->whereIn('entity_id', $ids)));
    }

    /** @return Builder<Course> */
    private static function courses(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Course::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids))->orderBy('title');
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getRelations(): array
    {
        return [EnrollmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseSessions::route('/'),
            'create' => CreateCourseSession::route('/create'),
            'view' => ViewCourseSession::route('/{record}'),
            'edit' => EditCourseSession::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\FormSubmissions;

use App\Actions\Forms\ConvertSubmissionToQuote;
use App\Enums\FieldType;
use App\Enums\SubmissionStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\DynamicFields;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** CDC 8.1 follow-up: statuses, internal notes, one-click conversion, CSV export. */
class FormSubmissionResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = FormSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Demandes';

    protected static ?string $modelLabel = 'demande';

    protected static ?string $navigationLabel = 'Messages reçus';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()->where('status', SubmissionStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Demande')->columns(3)->schema([
                TextEntry::make('form.name')->label('Formulaire'),
                TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (SubmissionStatus $state): string => $state->label()),
                TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i'),
            ]),
            Section::make('Réponses')->schema([
                TextEntry::make('answers')->hiddenLabel()->listWithLineBreaks()
                    ->state(fn (FormSubmission $record): array => $record->form->fields
                        ->map(fn ($f): string => $f->label.' : '.DynamicFields::display($f, $record->answer($f->name)))->all()),
            ]),
            Section::make('Suivi')->columns(3)->schema([
                TextEntry::make('notes')->label('Notes internes')->placeholder('—')->columnSpanFull(),
                TextEntry::make('source_path')->label('Page d’origine')->placeholder('—'),
                TextEntry::make('device')->label('Appareil')->placeholder('—'),
                TextEntry::make('utm')->label('Campagne')->placeholder('—')
                    ->formatStateUsing(fn (mixed $state): string => is_array($state) ? collect($state)->map(fn ($v, $k) => $k.'='.$v)->implode(', ') : '—'),
                TextEntry::make('quote.number')->label('Devis créé')->placeholder('—')
                    ->url(fn (FormSubmission $record): ?string => $record->quote_id ? QuoteResource::getUrl('edit', ['record' => $record->quote_id]) : null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i')->sortable()
                    ->description(fn (FormSubmission $record): ?string => $record->isLate() ? 'Délai dépassé' : null),
                TextColumn::make('form.name')->label('Formulaire'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('entity.name')->label('Entité')->toggleable(),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (SubmissionStatus $state): string => $state->label())
                    ->color(fn (SubmissionStatus $state): string => match ($state) {
                        SubmissionStatus::New => 'warning',
                        SubmissionStatus::InProgress => 'info',
                        SubmissionStatus::Done => 'success',
                        SubmissionStatus::Spam => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(SubmissionStatus::options()),
                SelectFilter::make('form')->label('Formulaire')->relationship('form', 'name'),
            ])
            ->recordActions([ViewAction::make(), self::followUpAction()]);
    }

    public static function followUpAction(): Action
    {
        return Action::make('follow_up')->label('Suivi')->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (FormSubmission $record): bool => self::user()->can('update', $record))
            ->fillForm(fn (FormSubmission $record): array => ['status' => $record->status->value, 'notes' => $record->notes])
            ->schema([
                Select::make('status')->label('Statut')->options(SubmissionStatus::options())->required(),
                Textarea::make('notes')->label('Notes internes')->rows(4)->maxLength(5000),
            ])
            ->action(function (FormSubmission $record, array $data): void {
                $status = SubmissionStatus::from($data['status']);
                $record->forceFill([
                    'status' => $status,
                    'notes' => $data['notes'],
                    'handled_at' => $status === SubmissionStatus::Done ? ($record->handled_at ?? now()) : $record->handled_at,
                ])->save();
            });
    }

    public static function convertAction(): Action
    {
        return Action::make('convert')->label('Créer un devis')->icon(Heroicon::OutlinedDocumentPlus)
            ->requiresConfirmation()
            ->modalDescription('Le client est retrouvé par son email (ou créé), puis un devis en brouillon est ouvert.')
            ->visible(fn (FormSubmission $record): bool => $record->quote_id === null && $record->email !== null
                && self::user()->can('quotes.create') && self::user()->can('update', $record))
            ->action(function (FormSubmission $record, Action $action): void {
                try {
                    $quote = app(ConvertSubmissionToQuote::class)($record);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title((string) collect($e->errors())->flatten()->first())->send();

                    return;
                }
                $action->redirect(QuoteResource::getUrl('edit', ['record' => $quote]));
            });
    }

    /** @return array<int, Action> */
    public static function fileActions(FormSubmission $record): array
    {
        return $record->form->fields
            ->filter(fn ($f): bool => $f->fieldType() === FieldType::File && is_string($record->answer($f->name)))
            ->map(fn ($f): Action => Action::make('file_'.$f->name)->label($f->label)->icon(Heroicon::OutlinedPaperClip)->color('gray')
                ->url(route('admin.form-files', [$record, $f->name])))
            ->values()->all();
    }

    /** @return Builder<FormSubmission> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return FormSubmission::query()->with('form.fields')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** CDC 6: every change made by the team, who and when, read-only (D058). */
class ActivityLogResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Accès';

    protected static ?string $modelLabel = 'modification';

    protected static ?string $navigationLabel = 'Journal des modifications';

    protected static ?string $pluralModelLabel = 'journal des modifications';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
            TextEntry::make('user.name')->label('Par')->placeholder('Compte supprimé'),
            TextEntry::make('event')->label('Action')->formatStateUsing(fn (string $state): string => ActivityLog::EVENTS[$state] ?? $state),
            TextEntry::make('subject')->label('Élément')
                ->state(fn (ActivityLog $record): string => $record->typeLabel().' · '.$record->subject_label),
            KeyValueEntry::make('changes')->label('Changements (avant → après)')->columnSpanFull()
                ->keyLabel('Champ')->valueLabel('Avant → après')
                ->state(fn (ActivityLog $record): array => collect($record->changes ?? [])
                    ->map(fn (array $change): string => self::show($change['old'] ?? null).' → '.self::show($change['new'] ?? null))->all())
                ->visible(fn (ActivityLog $record): bool => (bool) $record->changes),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Par')->placeholder('Compte supprimé')->searchable(),
                TextColumn::make('event')->label('Action')->badge()
                    ->formatStateUsing(fn (string $state): string => ActivityLog::EVENTS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')->label('Type')->formatStateUsing(fn (ActivityLog $record): string => $record->typeLabel()),
                TextColumn::make('subject_label')->label('Élément')->searchable()->limit(50)->wrap(),
            ])
            ->filters([
                SelectFilter::make('user_id')->label('Membre de l’équipe')
                    ->options(fn (): array => User::query()->whereIn('id', ActivityLog::query()->select('user_id'))->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('subject_type')->label('Type')->options(ActivityLog::TRACKED),
                SelectFilter::make('event')->label('Action')->options(ActivityLog::EVENTS),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }

    private static function show(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '—',
            is_bool($value) => $value ? 'oui' : 'non',
            default => (string) (is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)),
        };
    }
}

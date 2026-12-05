<?php

namespace App\Filament\Resources\Briefs;

use App\Actions\Projects\CompleteStage;
use App\Enums\BriefStatus;
use App\Enums\ProjectStageKey;
use App\Enums\StageStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Briefs\Pages\ListBriefs;
use App\Filament\Resources\Briefs\Pages\ViewBrief;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Brief;
use App\Models\Project;
use App\Models\User;
use App\Support\BriefSummary;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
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
use UnitEnum;

class BriefResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Brief::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = 'Demandes';

    protected static ?string $modelLabel = 'brief';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Brief')->columns(4)->schema([
                TextEntry::make('template.name')->label('Prestation'),
                TextEntry::make('client.name')->label('Client'),
                TextEntry::make('pack.name')->label('Pack')->placeholder('—'),
                TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (BriefStatus $state): string => $state->label()),
                TextEntry::make('quote.number')->label('Devis brouillon')->placeholder('—')
                    ->url(fn (Brief $record): ?string => $record->quote_id ? QuoteResource::getUrl('edit', ['record' => $record->quote_id]) : null),
            ]),
            Section::make('Réponses')->schema([
                TextEntry::make('summary')->label('Réponses du client')->hiddenLabel()->listWithLineBreaks()
                    ->state(fn (Brief $record): array => collect(BriefSummary::sections($record))
                        ->flatMap(fn (array $items, string $section): array => array_map(
                            fn (array $item): string => $section.' — '.$item['label'].' : '.$item['value'], $items))
                        ->values()->all()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', BriefStatus::Draft->value))
            ->columns([
                TextColumn::make('submitted_at')->label('Envoyé le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('template.name')->label('Prestation'),
                TextColumn::make('client.name')->label('Client')->searchable(),
                TextColumn::make('pack.name')->label('Pack')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (BriefStatus $state): string => $state->label()),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(BriefStatus::options())])
            ->recordActions([ViewAction::make()]);
    }

    public static function validateAction(): Action
    {
        return Action::make('validate')->label('Valider le brief')->icon(Heroicon::OutlinedCheckBadge)
            ->requiresConfirmation()
            ->visible(fn (Brief $record): bool => $record->status === BriefStatus::Submitted && self::user()->can('validate', $record))
            ->action(function (Brief $record): void {
                $record->forceFill(['status' => BriefStatus::Validated, 'validated_at' => now()])->save();
                // The first Kanban column is "brief validated": the project moves on to research.
                $stage = Project::query()->where('brief_id', $record->id)->first()?->stages()->where('stage', ProjectStageKey::BriefValidated->value)->first();
                if ($stage !== null && $stage->status !== StageStatus::Approved) {
                    app(CompleteStage::class)($stage);
                }
            });
    }

    /** @return Builder<Brief> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Brief::query()->with('template', 'client', 'pack')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBriefs::route('/'),
            'view' => ViewBrief::route('/{record}'),
        ];
    }
}

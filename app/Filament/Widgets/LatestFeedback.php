<?php

namespace App\Filament\Widgets;

use App\Support\DashboardScope;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** The written comments of the period, lowest marks first when asked (CDC 14, without AI until Q32). */
class LatestFeedback extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return SatisfactionOverview::canView();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Commentaires des participants')
            ->query(fn (): Builder => SatisfactionOverview::evaluations(DashboardScope::from($this->pageFilters))
                ->whereNotNull('comment')->where('comment', '!=', '')
                ->with('enrollment.session.course'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('rating')->label('Note')->formatStateUsing(fn (int $state): string => $state.' / 5')->sortable()
                    ->badge()->color(fn (int $state): string => $state >= 4 ? 'success' : ($state === 3 ? 'warning' : 'danger')),
                TextColumn::make('comment')->label('Commentaire')->wrap()->searchable(),
                TextColumn::make('enrollment.session.course.title')->label('Formation'),
                TextColumn::make('enrollment.session.starts_at')->label('Session')->date('d/m/Y'),
                TextColumn::make('created_at')->label('Reçu le')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                Filter::make('low')->label('Notes de 1 à 3')->query(fn (Builder $query): Builder => $query->where('rating', '<=', 3)),
            ])
            ->emptyStateHeading('Aucun commentaire sur la période')
            ->paginated([5, 10, 25]);
    }
}

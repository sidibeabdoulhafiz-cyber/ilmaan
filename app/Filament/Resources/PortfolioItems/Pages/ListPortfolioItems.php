<?php

namespace App\Filament\Resources\PortfolioItems\Pages;

use App\Filament\Resources\PortfolioItems\PortfolioItemResource;
use App\Models\PortfolioItem;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPortfolioItems extends ListRecords
{
    protected static string $resource = PortfolioItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Exporter les statistiques')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn (): bool => PortfolioItemResource::user()->can('portfolio.export'))
                ->action(fn (): StreamedResponse => $this->exportCsv()),
            CreateAction::make(),
        ];
    }

    /** CDC 10: views and hearts per case study over 7 and 30 days, by entity. */
    private function exportCsv(): StreamedResponse
    {
        abort_unless(PortfolioItemResource::user()->can('portfolio.export'), 403);
        $since7 = now()->subDays(6)->toDateString();
        $since30 = now()->subDays(29)->toDateString();
        $rows = PortfolioItemResource::getEloquentQuery()
            ->withSum(['viewStats as views_7' => fn ($q) => $q->where('day', '>=', $since7)], 'views')
            ->withSum(['viewStats as views_30' => fn ($q) => $q->where('day', '>=', $since30)], 'views')
            ->withSum(['viewStats as visitors_30' => fn ($q) => $q->where('day', '>=', $since30)], 'visitors')
            ->withSum('viewStats as views_total', 'views')
            ->withCount('reactions')->orderBy('entity_id')->get()
            ->map(fn (PortfolioItem $item): array => [
                $item->entity->name, $item->title, $item->client_name, $item->category, $item->status->label(),
                (int) $item->getAttribute('views_7'), (int) $item->getAttribute('views_30'), (int) $item->getAttribute('visitors_30'),
                (int) $item->getAttribute('views_total'), (int) $item->getAttribute('reactions_count'),
            ])->all();

        return CsvExport::download('portfolio-statistiques.csv',
            ['Entité', 'Réalisation', 'Client', 'Type', 'Statut', 'Vues 7 j', 'Vues 30 j', 'Visiteurs 30 j', 'Vues totales', 'Cœurs'], $rows);
    }
}

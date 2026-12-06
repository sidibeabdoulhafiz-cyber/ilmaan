<?php

namespace App\Filament\Pages;

use App\Support\DashboardScope;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

/** CDC 9.1 and 18: each branch is followed on its own, over a chosen period. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        $entities = DashboardScope::entityOptions();

        return $schema->components([
            Select::make('entity')->label('Branche')->options($entities)
                ->placeholder(count($entities) > 1 ? 'Toutes mes branches' : null)
                ->selectablePlaceholder(count($entities) > 1)
                ->default(count($entities) === 1 ? array_key_first($entities) : null),
            Select::make('period')->label('Période')->options(DashboardScope::PERIODS)->default(30)->selectablePlaceholder(false),
        ]);
    }
}

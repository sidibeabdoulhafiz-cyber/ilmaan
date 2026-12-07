<?php

namespace App\Filament\Pages;

use App\Support\Guide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** D063: the team guide, readable in the back office and downloadable as PDF; every team member can open it. */
class AdminGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Accès';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Guide d’utilisation';

    protected static ?string $title = 'Guide du back-office';

    protected static ?string $slug = 'guide';

    protected string $view = 'filament.admin-guide';

    /** @return array{html: string, toc: array<int, array{id: string, title: string}>} */
    public function guide(): array
    {
        return Guide::render(Guide::ADMIN);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('Télécharger en PDF')->icon(Heroicon::OutlinedArrowDownTray)->url(route('admin.guide.pdf')),
            Action::make('client')->label('Guide des clients')->icon(Heroicon::OutlinedUserGroup)->color('gray')
                ->url(route('guide.show'), shouldOpenInNewTab: true),
        ];
    }
}

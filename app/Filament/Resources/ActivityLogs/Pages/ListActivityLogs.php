<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected ?string $subheading = 'Qui a modifié quoi, et quand. Les mots de passe et clés ne sont jamais enregistrés. Le journal est conservé un an et ne peut pas être modifié.';
}

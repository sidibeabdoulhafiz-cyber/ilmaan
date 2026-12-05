<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/** Titles written the French way: one capital at the start ("Pages légales", not "Pages Légales"). */
trait FrenchLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}

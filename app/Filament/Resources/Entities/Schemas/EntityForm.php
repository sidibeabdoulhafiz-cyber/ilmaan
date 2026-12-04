<?php

namespace App\Filament\Resources\Entities\Schemas;

use App\Enums\EntityStatus;
use App\Support\ReservedSlugs;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class EntityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Entité')->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse (chemin)')->prefix('/')
                    ->required()->maxLength(60)->regex('/^[a-z0-9-]+$/')
                    ->rule(Rule::notIn(ReservedSlugs::ALL))
                    ->unique(ignoreRecord: true)
                    ->helperText('Lettres minuscules, chiffres et tirets. Une adresse modifiée devra recevoir une redirection 301.'),
                Select::make('status')->label('Statut')->options(EntityStatus::options())->required()->default(EntityStatus::Active->value),
                TextInput::make('sort_order')->label('Ordre')->numeric()->minValue(0)->default(0),
                Toggle::make('is_portal')->label('Portail du groupe')->disabled(),
            ]),
        ]);
    }
}

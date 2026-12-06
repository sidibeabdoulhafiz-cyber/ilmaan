<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected ?string $subheading = 'Chaque entité a sa page « Conseils » (par exemple /creative/conseils). Les trois derniers articles s’affichent aussi sur sa page d’accueil.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvel article')];
    }
}

<?php

namespace App\Filament\Resources\PortfolioAlbums;

use App\Enums\AlbumLayout;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PortfolioAlbums\Pages\EditPortfolioAlbum;
use App\Filament\Resources\PortfolioAlbums\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\PortfolioItems\PortfolioItemResource;
use App\Models\PortfolioAlbum;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Images of one album: reached from its case study, not listed in the navigation. */
class PortfolioAlbumResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PortfolioAlbum::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'album';

    protected static ?string $slug = 'portfolio-albums';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titre')->required()->maxLength(120),
            Select::make('layout')->label('Présentation')->options(AlbumLayout::options())->required(),
        ]);
    }

    public static function getRelations(): array
    {
        return [ImagesRelationManager::class];
    }

    /** @return Builder<PortfolioAlbum> */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = Auth::guard('staff')->user();
        $ids = $user->accessibleEntityIds();

        return PortfolioAlbum::query()->with('item')
            ->when($ids !== null, fn (Builder $q) => $q->whereHas('item', fn (Builder $item) => $item->whereIn('entity_id', $ids)));
    }

    /** Albums have no list of their own: breadcrumbs lead back to the portfolio. */
    public static function getIndexUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        return PortfolioItemResource::getUrl('index', isAbsolute: $isAbsolute, panel: $panel, tenant: $tenant);
    }

    public static function getPages(): array
    {
        return ['edit' => EditPortfolioAlbum::route('/{record}/edit')];
    }
}

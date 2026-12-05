<?php

use App\Models\PortfolioItem;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SoftPortfolioSeeder;
use Illuminate\Support\Facades\Storage;

it('publishes the Soft case studies once and shows them on the coming-soon page', function () {
    Storage::fake('local');
    Storage::fake('portfolio');
    $this->seed(DatabaseSeeder::class);

    $this->seed(SoftPortfolioSeeder::class);
    $this->seed(SoftPortfolioSeeder::class);

    expect(PortfolioItem::query()->published()->pluck('slug')->all())
        ->toEqualCanonicalizing(['plateforme-coffaci', 'plateforme-mondialito-sports']);

    $this->get('/soft')->assertOk()->assertSee('Plateforme du COFFACI')->assertSee('Plateforme de Mondialito Sports');
    $this->get('/soft/portfolio/plateforme-coffaci')->assertOk()->assertSee('www.coffaci.com');
});

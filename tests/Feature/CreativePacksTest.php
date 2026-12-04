<?php

use App\Models\Pack;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('lists the four Creative packs with their delays and revisions, on quote while prices are unknown', function () {
    $this->get('/creative')->assertOk()
        ->assertSeeInOrder(['Starter', 'Essentiel', 'Premium', 'Signature'])
        ->assertSee('5 à 7 jours')
        ->assertSee('Tarif sur devis')
        ->assertSee('Identité visuelle et branding');
});

it('shows a pack page with structured data and the price once set', function () {
    Pack::where('slug', 'starter')->update(['price' => 150000]);

    $this->get('/creative/packs/starter')->assertOk()
        ->assertSee(Money::fcfa(150000))
        ->assertSee('150')
        ->assertSee('"priceCurrency":"XOF"', false);
});

it('hides unpublished packs', function () {
    Pack::where('slug', 'premium')->update(['is_published' => false]);

    $this->get('/creative')->assertDontSee('Premium');
    $this->get('/creative/packs/premium')->assertNotFound();
});

it('does not show Creative packs on Academy', function () {
    $this->get('/academy')->assertDontSee('Signature');
});

<?php

use App\Models\BriefTemplate;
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

    $this->get('/creative')->assertDontSee(url('creative/packs/premium').'"', false);
    $this->get('/creative/packs/premium')->assertNotFound();
});

it('does not show Creative packs on Academy', function () {
    $this->get('/academy')->assertDontSee('Signature');
});

it('groups packs by category and never mixes branding with the tournament packs', function () {
    $this->get('/creative')->assertOk()
        ->assertSeeInOrder([
            'Branding et identité visuelle', 'Starter', 'Essentiel', 'Premium', 'Signature',
            'Infographie spécial tournoi', 'Starter', Money::fcfa(70000), '15 créations maximum',
            'Dynamique', Money::fcfa(150000), 'Premium', Money::fcfa(300000), 'Royal', Money::fcfa(500000), '150 créations maximum',
        ])
        ->assertSee('href="#packs-tournoi"', false);

    $this->get('/creative/packs/tournoi-royal')->assertOk()
        ->assertSee('Infographie spécial tournoi')
        ->assertSee('Teaser vidéo animé')
        ->assertSee('150 créations maximum');
});

it('only offers the questionnaires and packs that fit the chosen pack category', function () {
    $tournament = BriefTemplate::where('slug', 'tournoi')->firstOrFail();
    $royal = Pack::where('slug', 'tournoi-royal')->firstOrFail();

    // The category's only questionnaire opens straight away (D026).
    $this->get('/creative/brief?pack=tournoi-royal')
        ->assertRedirect(route('client.briefs.start', ['template' => $tournament->id, 'pack' => $royal->id]));

    $other = BriefTemplate::where('slug', 'autre')->firstOrFail();

    expect(Pack::query()->forBriefTemplate($tournament->id)->pluck('slug')->all())
        ->toEqualCanonicalizing(['tournoi-starter', 'tournoi-dynamique', 'tournoi-premium', 'tournoi-royal'])
        ->and(Pack::query()->forBriefTemplate($other->id)->count())->toBe(8);
});

it('lets visitors share a pack, the portfolio and a work, without loading anything from the networks', function () {
    $pack = Pack::where('slug', 'tournoi-royal')->firstOrFail();
    $this->get('/creative/packs/tournoi-royal')->assertOk()
        ->assertSee('data-share', false)
        ->assertSee('https://wa.me/?text='.rawurlencode('Pack Royal'), false)
        ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($pack->publicUrl()), false)
        ->assertDontSee('<script src="https://', false);

    $this->get('/creative/portfolio')->assertOk()->assertSee('Partager le portfolio');
});

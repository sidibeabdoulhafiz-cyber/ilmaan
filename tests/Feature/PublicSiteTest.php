<?php

use App\Enums\EntityStatus;
use App\Models\AppSetting;
use App\Models\Course;
use App\Models\Entity;
use App\Models\WaitlistSignup;
use Database\Seeders\EntitySeeder;

beforeEach(fn () => $this->seed(EntitySeeder::class));

it('renders the group portal with the signature, without the arabic name', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('la connaissance au service de la recherche', false)
        ->assertDontSee('lang="ar"', false)
        ->assertSee('ILMAAN Creative')
        ->assertSee('ILMAAN Academy');
});

it('renders each entity on its own path with its own header, hero and footer', function (string $path, string $cta) {
    $this->get($path)
        ->assertOk()
        ->assertSee($cta)
        ->assertSee('Une entité du groupe ILMAAN')
        ->assertSee('Nos entités');
})->with([
    ['/creative', 'Démarrer mon brief'],
    ['/academy', 'Voir les formations'],
]);

it('keeps the courses anchor alive while no course is published', function () {
    $this->get('/academy')->assertSee('id="formations"', false)->assertSee('Les prochaines formations seront annoncées ici.');

    Course::factory()->create(['entity_id' => Entity::where('slug', 'academy')->firstOrFail()->id]);
    $this->get('/academy')->assertSee('id="formations"', false)->assertDontSee('Les prochaines formations seront annoncées ici.');

    $this->get('/creative')->assertDontSee('id="formations"', false);
});

it('injects the entity theme as design tokens', function () {
    $this->get('/creative')->assertSee('--ilm-primary:#f39200', false);
    $this->get('/academy')->assertSee('--ilm-primary:#3fa535', false);
});

it('drops unsafe theme values', function () {
    $creative = Entity::where('slug', 'creative')->firstOrFail();
    AppSetting::updateOrCreate(['entity_id' => $creative->id, 'key' => 'theme'], [
        'group' => 'theme', 'value' => ['primary' => 'red;}body{display:none', 'accent' => '#123456'],
    ]);

    $this->get('/creative')
        ->assertDontSee('display:none', false)
        ->assertSee('--ilm-accent:#123456', false);
});

it('shows a waitlist page for a coming soon entity and stores signups', function () {
    $this->get('/sawa')->assertOk()->assertSee('Soyez prévenu de l’ouverture');

    $this->post('/sawa/liste-attente', ['email' => 'Awa@Example.ci'])->assertRedirect();
    $this->post('/sawa/liste-attente', ['email' => 'awa@example.ci'])->assertRedirect();

    expect(WaitlistSignup::count())->toBe(1)
        ->and(WaitlistSignup::first()->email)->toBe('awa@example.ci');
});

it('ignores waitlist bots caught by the honeypot', function () {
    $this->post('/sawa/liste-attente', ['email' => 'bot@spam.test', 'website' => 'http://spam'])->assertRedirect();

    expect(WaitlistSignup::count())->toBe(0);
});

it('refuses the waitlist on an active entity', function () {
    $this->post('/creative/liste-attente', ['email' => 'a@b.ci'])->assertNotFound();
});

it('hides hidden and unknown entities', function () {
    Entity::where('slug', 'academy')->update(['status' => EntityStatus::Hidden]);

    $this->get('/academy')->assertNotFound()->assertSee('Page introuvable');
    $this->get('/inconnu')->assertNotFound();
    $this->get('/')->assertDontSee('ILMAAN Academy');
});

it('serves a new entity created in the database without code changes', function () {
    $entity = Entity::factory()->create(['name' => 'ILMAAN Nova', 'slug' => 'nova']);
    AppSetting::create(['entity_id' => $entity->id, 'group' => 'hero', 'key' => 'hero', 'value' => ['title' => 'Bienvenue chez Nova']]);

    $this->get('/nova')->assertOk()->assertSee('Bienvenue chez Nova');
});

it('flushes the settings cache when a setting changes', function () {
    $this->get('/creative')->assertSee('Branding et identité visuelle');

    $creative = Entity::where('slug', 'creative')->firstOrFail();
    AppSetting::where('entity_id', $creative->id)->where('key', 'hero')->firstOrFail()
        ->update(['value' => ['title' => 'Nouveau titre']]);

    $this->get('/creative')->assertSee('Nouveau titre');
});

it('applies the hero background style chosen in the settings', function () {
    $this->get('/creative')->assertSee('hero--aurora', false);
    $academy = Entity::where('slug', 'academy')->firstOrFail();
    $hero = AppSetting::where('entity_id', $academy->id)->where('key', 'hero')->firstOrFail();
    $hero->update(['value' => [...$hero->value, 'background' => null]]);

    $this->get('/academy')->assertDontSee('hero--aurora', false);
});

it('never lists an entity twice in the menu', function () {
    // The group menu already links every entity: no second "Nos entités" list.
    $portal = $this->get('/')->getContent();
    expect(substr_count($portal, 'menu-link px-0'))->toBe(0)
        ->and($portal)->not->toContain('Groupe ILMAAN<svg') // no drop-down repeating the logo
        ->and(substr_count($this->get('/creative')->getContent(), 'menu-link px-0'))->toBeGreaterThan(0);
    // A label that repeats its title is not shown twice.
    expect($portal)->not->toMatch('/<p class="eyebrow">\s*Nos entités\s*<\/p>/');

    // An entity added in the admin and missing from the group menu is a plain link, named like its neighbours.
    Entity::create(['name' => 'ILMAAN Company', 'slug' => 'company', 'status' => 'coming_soon', 'is_portal' => false, 'sort_order' => 9]);
    $this->get('/')->assertSee('class="nav-link">Company</a>', false)->assertDontSee('Groupe ILMAAN<svg', false);
});

it('shows a WhatsApp button in the footer only once a number is set', function () {
    $this->get('/creative')->assertSee('https://wa.me/2250716640578', false); // Creative's number (Q19)

    $creative = Entity::where('slug', 'creative')->firstOrFail();
    $contacts = AppSetting::where('entity_id', $creative->id)->where('key', 'contacts')->firstOrFail();
    $contacts->update(['value' => [...$contacts->value, 'whatsapp' => null]]);

    $this->get('/creative')->assertDontSee('wa.me/', false);
});

<?php

use App\Enums\LegalPageKey;
use App\Enums\PortfolioStatus;
use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Filament\Resources\LegalPages\RelationManagers\VersionsRelationManager;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use App\Models\Pack;
use App\Models\PortfolioItem;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function groupPage(LegalPageKey $key): LegalPage
{
    return LegalPage::query()->forGroup()->where('key', $key->value)->firstOrFail();
}

it('shows an honest, unindexed notice while a legal text is not published', function () {
    $this->get('/mentions-legales')->assertOk()
        ->assertSee('Ce texte est en cours de rédaction.')
        ->assertSee('<meta name="robots" content="noindex">', false);
});

it('shows the version in force, its date, and the entity addition on the entity site', function () {
    $page = groupPage(LegalPageKey::TermsOfSale);
    LegalPageVersion::factory()->for($page, 'page')->create(['number' => 1, 'body' => "## Ancien\n\nTexte v1", 'published_at' => now()->subMonth()]);
    LegalPageVersion::factory()->for($page, 'page')->create(['number' => 2, 'body' => "## Prix\n\nTexte v2 <script>alert(1)</script>", 'published_at' => now()->subDay()]);
    LegalPageVersion::factory()->for($page, 'page')->create(['number' => 3, 'body' => 'Brouillon futur', 'published_at' => now()->addWeek()]);

    $this->get('/conditions-de-vente')->assertOk()
        ->assertSee('Texte v2')->assertSee('version 2')
        ->assertDontSee('Texte v1')->assertDontSee('Brouillon futur')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('<link rel="canonical" href="'.url('/conditions-de-vente').'">', false);

    // Without an addition the entity copy points to the group address.
    $this->get('/creative/conditions-de-vente')->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/conditions-de-vente').'">', false);

    $addition = LegalPage::create(['entity_id' => $this->creative->id, 'key' => LegalPageKey::TermsOfSale]);
    LegalPageVersion::factory()->for($addition, 'page')->published()->create(['body' => 'Acompte de démarrage']);

    $this->get('/creative/conditions-de-vente')->assertOk()
        ->assertSee('Texte v2')->assertSee('Dispositions propres à ILMAAN Creative')->assertSee('Acompte de démarrage')
        ->assertSee('<link rel="canonical" href="'.url('/creative/conditions-de-vente').'">', false);
});

it('links the six legal pages from the footer, sign-up and payment', function () {
    $response = $this->get('/creative')->assertOk();
    foreach (LegalPageKey::cases() as $key) {
        $response->assertSee(url('creative/'.$key->slug()), false);
    }

    $this->get('/inscription')->assertOk()
        ->assertSee(url('conditions-utilisation'), false)->assertSee(url('confidentialite'), false);
});

it('stores the accepted version numbers with the timestamped sign-up acceptance', function () {
    LegalPageVersion::factory()->for(groupPage(LegalPageKey::TermsOfUse), 'page')->create(['number' => 4, 'published_at' => now()->subDay()]);

    $this->post('/inscription', [
        'name' => 'Awa Koné', 'email' => 'awa@example.ci', 'phone' => '+2250700000099',
        'password' => 'Un-mot-de-passe-2026!', 'password_confirmation' => 'Un-mot-de-passe-2026!', 'terms' => '1',
    ])->assertRedirect();

    $user = User::where('email', 'awa@example.ci')->firstOrFail();
    expect($user->terms_accepted_at)->not->toBeNull()
        ->and($user->legal_acceptances)->toBe(['terms_of_use' => 4, 'privacy' => null]);
});

it('freezes published versions and lets an authorised editor publish a new one', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $page = groupPage(LegalPageKey::Privacy);
    $published = LegalPageVersion::factory()->for($page, 'page')->published()->create();
    $draft = LegalPageVersion::factory()->for($page, 'page')->create(['number' => 2]);

    $creativeManager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();

    expect($admin->can('update', $published))->toBeFalse()
        ->and($admin->can('update', $draft))->toBeTrue()
        // A single-entity manager cannot touch the group text.
        ->and($creativeManager->can('update', $page))->toBeFalse();

    $this->actingAs($admin, 'staff');
    livewire(VersionsRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditLegalPage::class])
        ->callTableAction('publish', $draft, ['published_at' => now()->toDateTimeString()])
        ->assertHasNoTableActionErrors();

    expect($draft->fresh()->isPublished())->toBeTrue()
        ->and($page->currentVersion()?->number)->toBe(2);
});

it('lists only public, published pages in the sitemaps', function () {
    $pack = Pack::where('entity_id', $this->creative->id)->firstOrFail();
    $pack->update(['is_published' => true]);
    $published = PortfolioItem::factory()->for($this->creative)->create(['status' => PortfolioStatus::Published, 'published_at' => now()]);
    $draft = PortfolioItem::factory()->for($this->creative)->create();
    LegalPageVersion::factory()->for(groupPage(LegalPageKey::LegalNotice), 'page')->published()->create();

    $this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(url('sitemaps/creative.xml'), false)
        ->assertSee(url('sitemaps/ilmaan.xml'), false);

    $this->get('/sitemaps/creative.xml')->assertOk()
        ->assertSee($pack->publicUrl(), false)
        ->assertSee($published->publicUrl(), false)
        ->assertDontSee($draft->publicUrl(), false);

    $this->get('/sitemaps/ilmaan.xml')->assertOk()
        ->assertSee(url('mentions-legales'), false)
        ->assertDontSee(url('confidentialite'), false); // not published yet

    $this->creative->update(['status' => 'hidden']);
    $this->get('/sitemaps/creative.xml')->assertNotFound();
});

it('keeps non-production copies out of search engines', function () {
    $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
    $this->get('/creative')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('redirects a moved address and records the move when a slug changes', function () {
    $item = PortfolioItem::factory()->for($this->creative)->create(['slug' => 'ancien-nom', 'status' => PortfolioStatus::Published, 'published_at' => now()]);
    $item->update(['slug' => 'nouveau-nom']);

    $this->get('/creative/portfolio/ancien-nom')->assertRedirect(url('creative/portfolio/nouveau-nom'))->assertStatus(301);
    expect(Redirect::where('from_path', '/creative/portfolio/ancien-nom')->value('hits'))->toBe(1);

    // A manual redirect never shadows a live page, and works for addresses no route matches.
    Redirect::create(['from_path' => '/creative', 'to_url' => '/']);
    Redirect::create(['from_path' => '/Vieux/Chemin/Profond/', 'to_url' => '/creative/portfolio']);
    $this->get('/creative')->assertOk();
    $this->get('/vieux/chemin/profond?x=1')->assertRedirect(url('creative/portfolio'));
});

it('emits share tags and the organisation graph with editable SEO fields', function () {
    $item = PortfolioItem::factory()->for($this->creative)->create([
        'status' => PortfolioStatus::Published, 'published_at' => now(),
        'seo_title' => 'Titre optimisé', 'seo_description' => 'Description optimisée',
    ]);

    $this->get($item->publicUrl())->assertOk()
        ->assertSee('<title>Titre optimisé</title>', false)
        ->assertSee('<meta property="og:description" content="Description optimisée">', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"parentOrganization"', false);

    $this->get('/')->assertOk()->assertSee('"subOrganization"', false)->assertSee('"@type":"WebSite"', false);
});

it('turns the plain opening hours chosen in the admin into local business data for search engines', function () {
    $creative = Entity::where('slug', 'creative')->firstOrFail();
    $contacts = AppSetting::where('entity_id', $creative->id)->where('key', 'contacts')->firstOrFail();
    $contacts->update(['value' => [...$contacts->value,
        'address' => ['street' => 'Cocody', 'city' => 'Abidjan', 'country' => 'CI'],
        'hours' => ['days' => 'Mo-Sa', 'opens' => '08:00', 'closes' => '18:00'],
    ]]);

    $this->get('/creative')->assertOk()->assertSee('"openingHours":"Mo-Sa 08:00-18:00"', false);
});

it('draws a share picture in the entity colours while none is uploaded, and uses the uploaded one otherwise', function () {
    Storage::fake('local');
    $response = $this->get('/partage/creative.png')->assertOk()->assertHeader('content-type', 'image/png');
    $size = getimagesizefromstring($response->getContent());
    expect([$size[0], $size[1]])->toBe([1200, 630]);

    $this->get('/creative')->assertSee('<meta property="og:image" content="'.route('share-image', 'creative').'">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $creative = Entity::where('slug', 'creative')->firstOrFail();
    AppSetting::updateOrCreate(['entity_id' => $creative->id, 'key' => 'seo'], ['group' => 'seo', 'value' => ['share_image' => '/site/partage/creative.jpg']]);
    $this->get('/creative')->assertSee('content="'.url('/site/partage/creative.jpg').'"', false)->assertDontSee('og:image:width', false);

    $creative->update(['status' => 'hidden']);
    $this->get('/partage/creative.png')->assertNotFound();
});

it('gives every public page its own description and its own canonical address', function () {
    $description = fn (string $path): string => preg_match('/<meta name="description" content="([^"]*)"/', $this->get($path)->getContent(), $m) ? $m[1] : '';

    $pages = ['/', '/creative', '/academy', '/creative/brief', '/creative/formulaires/devis', '/creative/packs/tournoi-royal'];
    $descriptions = array_map($description, $pages);
    expect(array_unique($descriptions))->toHaveCount(count($pages))
        ->and($description('/creative/packs/tournoi-royal'))->toMatch('/500.000 FCFA/u');

    $this->get('/creative/formulaires/devis')->assertSee('<link rel="canonical" href="'.url('/creative/formulaires/devis').'">', false);
});

<?php

use App\Enums\AnnouncementKind;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Models\Announcement;
use App\Models\Coupon;
use App\Models\Entity;
use App\Models\User;
use App\Support\Announcements;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\URL;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

it('shows a live top bar on its own site only, within its dates', function () {
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Portes ouvertes samedi', 'button_url' => '/creative/brief']);
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Plus tard', 'starts_at' => now()->addDay()]);
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Terminée', 'ends_at' => now()->subMinute()]);
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Brouillon', 'is_published' => false]);

    $this->get('/creative')->assertOk()->assertSee('Portes ouvertes samedi')
        ->assertDontSee('Plus tard')->assertDontSee('Terminée')->assertDontSee('Brouillon');
    $this->get('/academy')->assertDontSee('Portes ouvertes samedi');
});

it('keeps only the highest priority announcement per place', function () {
    Announcement::factory()->create(['title' => 'Annonce du groupe', 'priority' => 1]);
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Annonce Creative', 'priority' => 5]);

    $this->get('/creative')->assertSee('Annonce Creative')->assertDontSee('Annonce du groupe');
    $this->get('/academy')->assertSee('Annonce du groupe');
});

it('targets pages and signed-in clients', function () {
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Sur le portfolio', 'pages' => ['/creative/portfolio*']]);
    Announcement::factory()->create(['entity_id' => $this->creative->id, 'kind' => AnnouncementKind::HeroBanner, 'title' => 'Pour nos clients', 'audience' => 'members']);

    $this->get('/creative')->assertDontSee('Sur le portfolio')->assertDontSee('Pour nos clients');
    $this->get('/creative/portfolio')->assertSee('Sur le portfolio');
    $this->actingAs(User::factory()->create())->get('/creative')->assertSee('Pour nos clients');
});

it('carries the linked promo code in the popup button, with a countdown', function () {
    $coupon = Coupon::factory()->create(['code' => 'ECLAIR20', 'value' => 20]);
    Announcement::factory()->create([
        'entity_id' => $this->creative->id, 'kind' => AnnouncementKind::Popup, 'title' => 'Offre éclair', 'button_label' => 'J’en profite',
        'button_url' => '/creative/brief', 'coupon_id' => $coupon->id, 'countdown' => true, 'ends_at' => now()->addHours(5), 'frequency' => 'session',
    ]);

    $this->get('/creative')->assertSee('<dialog class="ann-popup"', false)
        ->assertSee('href="/creative/brief?promo=ECLAIR20"', false)
        ->assertSee('data-countdown=', false)->assertSee('data-frequency="session"', false);
});

it('previews an unpublished announcement only through a signed link, which may be framed', function () {
    $draft = Announcement::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Pas encore publiée', 'is_published' => false]);

    $this->get('/creative?'.Announcements::PREVIEW_PARAMETER.'='.$draft->id)->assertDontSee('Pas encore publiée')->assertHeader('X-Frame-Options', 'DENY');

    $signed = URL::temporarySignedRoute('entity.home', now()->addMinutes(5), ['entitySlug' => 'creative', Announcements::PREVIEW_PARAMETER => $draft->id]);
    $this->get($signed)->assertSee('Pas encore publiée')->assertHeader('X-Frame-Options', 'SAMEORIGIN');

    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');
    $this->get(route('admin.announcements.preview', $draft))->assertOk()->assertSee('Aperçu mobile', false)->assertSee('signature=', false);
});

it('fills the form from a ready-made model and keeps entity managers to their sites', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $academyNews = Announcement::factory()->create(['entity_id' => $this->academy->id]);
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(ManageAnnouncements::class)
        ->mountAction('create')
        ->fillForm(['template' => 'flash'])
        ->assertSchemaStateSet(['kind' => 'popup', 'countdown' => true, 'title' => 'Offre éclair'])
        ->fillForm(['ends_at' => now()->addDay()->format('Y-m-d H:i'), 'is_published' => true])
        ->callMountedAction()
        ->assertHasNoActionErrors();
    expect(Announcement::where('title', 'Offre éclair')->value('kind'))->toBe(AnnouncementKind::Popup);

    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ManageAnnouncements::class)->assertCanNotSeeTableRecords([$academyNews]);
    $this->get(route('admin.announcements.preview', $academyNews))->assertForbidden();
});

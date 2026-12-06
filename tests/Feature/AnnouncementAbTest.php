<?php

use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Models\Announcement;
use App\Models\AnnouncementStat;
use App\Models\Entity;
use App\Models\User;
use App\Support\AbTest;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->banner = Announcement::factory()->create(['title' => 'Version originale', 'button_label' => 'Voir', 'button_url' => '/creative', 'frequency' => 'daily', 'pages' => ['/creative']]);
});

function abVariant(Announcement $parent, array $attributes = []): Announcement
{
    return Announcement::factory()->create([...$attributes, 'variant_of_id' => $parent->id, 'kind' => $parent->kind, 'pages' => null]);
}

function abStats(Announcement $announcement, int $views, int $clicks): void
{
    AnnouncementStat::create(['announcement_id' => $announcement->id, 'day' => now()->toDateString(), 'views' => $views, 'clicks' => $clicks]);
}

it('shows each visitor one version, kept for the whole visit, with the targeting of the tested announcement', function () {
    $variant = abVariant($this->banner, ['title' => 'Version audacieuse']);
    abVariant($this->banner, ['title' => 'Brouillon de variante', 'is_published' => false]);

    $shown = collect(range(1, 12))->map(function () {
        $this->flushSession();
        $page = $this->get('/creative')->assertOk()->assertDontSee('Brouillon de variante');
        $title = str_contains($page->getContent(), 'Version audacieuse') ? 'B' : 'A';
        expect(str_contains($this->get('/creative')->getContent(), $title === 'B' ? 'Version audacieuse' : 'Version originale'))->toBeTrue();

        return $title;
    });
    expect($shown->unique()->sort()->values()->all())->toBe(['A', 'B']);

    // The variant follows the pages of the tested announcement, not its own.
    $this->get('/academy')->assertDontSee('Version audacieuse')->assertDontSee('Version originale');
    expect(Announcement::query()->liveOn(Entity::where('slug', 'creative')->firstOrFail())->pluck('id')->all())->toBe([$this->banner->id]);
    $this->flushSession();
    $this->withSession(['ab_version.'.$this->banner->id => $variant->id])->get('/creative')
        ->assertSee('Version audacieuse')->assertSee('data-frequency="daily"', false);
});

it('counts real views and clicks once per visit, and ignores robots and unpublished versions', function () {
    $url = route('announcements.signal', $this->banner);
    $this->post($url, ['event' => 'view'])->assertNoContent();
    $this->post($url, ['event' => 'view'])->assertNoContent();
    $this->post($url, ['event' => 'click'])->assertNoContent();
    $this->withHeader('User-Agent', 'Googlebot/2.1')->post($url, ['event' => 'view']);
    $this->post($url, ['event' => 'hover'])->assertSessionHasErrors('event');

    expect(AnnouncementStat::sole())->views->toBe(1)->clicks->toBe(1);
    $draft = abVariant($this->banner, ['is_published' => false]);
    $this->post(route('announcements.signal', $draft), ['event' => 'view'])->assertNotFound();
});

it('gives a verdict only with enough views and a clear gap', function () {
    $variant = abVariant($this->banner);
    abStats($this->banner, 40, 2);
    abStats($variant, 40, 9);
    expect(AbTest::verdict(AbTest::results($this->banner)))->toContain('Pas encore assez de données');

    AnnouncementStat::query()->delete();
    abStats($this->banner, 1000, 30);
    abStats($variant, 1000, 33);
    expect(AbTest::verdict(AbTest::results($this->banner)))->toContain('Pas de différence nette');

    AnnouncementStat::query()->delete();
    abStats($this->banner, 1000, 30);
    abStats($variant, 1000, 70);
    expect(AbTest::verdict(AbTest::results($this->banner)))->toBe('Version B fait clairement mieux (7,0 % de clics). Vous pouvez la garder.');
});

it('lets the manager create a variant, read the results and keep the winner', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(ManageAnnouncements::class)->callTableAction('variant', $this->banner);
    $variant = Announcement::where('variant_of_id', $this->banner->id)->sole();
    expect($variant)->is_published->toBeFalse()->title->toBe('Version originale');

    $variant->update(['title' => 'Version gagnante', 'is_published' => true]);
    abStats($variant, 500, 40);
    livewire(ManageAnnouncements::class)
        ->assertTableActionVisible('results', $this->banner)->assertTableActionHidden('variant', $variant)
        ->mountTableAction('results', $variant)->assertSee('Version gagnante')->assertSee('8,0 %');

    livewire(ManageAnnouncements::class)->callTableAction('keep', $variant);
    expect($this->banner->fresh())->title->toBe('Version gagnante')->is_published->toBeTrue()->pages->toBe(['/creative'])
        ->and($variant->fresh()->is_published)->toBeFalse();
});

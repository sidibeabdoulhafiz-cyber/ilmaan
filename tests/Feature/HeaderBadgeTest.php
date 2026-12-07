<?php

use App\Enums\AnnouncementKind;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Models\Announcement;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Announcement::query()->delete();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

it('shows a scheduled news badge in the header of the chosen site, linking to another entity', function () {
    $badge = Announcement::factory()->create([
        'kind' => AnnouncementKind::HeaderBadge, 'entity_id' => $this->creative->id, 'title' => 'Session Academy ouverte',
        'button_url' => '/academy#sessions', 'frequency' => 'once', 'pages' => null,
    ]);

    $this->get('/creative')->assertOk()
        ->assertSee('class="news-badge news-badge--'.$badge->tone.'"', false)->assertSee('href="/academy#sessions"', false)
        ->assertSee('data-frequency="always"', false)->assertSee('Session Academy ouverte');
    $this->get('/academy')->assertOk()->assertDontSee('news-badge', false);

    $badge->update(['starts_at' => now()->addDay()]);
    $this->get('/creative')->assertDontSee('news-badge', false);
});

it('keeps the badge text short enough for a phone header', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(ManageAnnouncements::class)->callAction('create', [
        'kind' => AnnouncementKind::HeaderBadge->value, 'entity_id' => $this->creative->id, 'title' => str_repeat('a', 33),
        'tone' => 'primary', 'frequency' => 'always', 'audience' => 'all', 'device' => 'all',
    ])->assertHasActionErrors(['title' => 'max']);
});

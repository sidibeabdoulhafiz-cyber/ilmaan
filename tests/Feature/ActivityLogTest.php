<?php

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\Entity;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function activityStaff(string $email): User
{
    $user = User::where('email', $email)->firstOrFail();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

it('logs who created, changed and deleted what, with the old and new values', function () {
    expect(ActivityLog::count())->toBe(0); // seeding without a team member logs nothing

    $editor = activityStaff('creative@ilmaan.test');
    $testimonial = Testimonial::factory()->create(['entity_id' => $this->creative->id, 'author_name' => 'Awa Koné', 'quote' => 'Très bien.']);
    $testimonial->update(['quote' => 'Excellent travail.']);
    $testimonial->touch(); // only the date moves: nothing to log
    $testimonial->delete();

    $logs = ActivityLog::orderBy('id')->get();
    expect($logs->pluck('event')->all())->toBe(['created', 'updated', 'deleted'])
        ->and($logs->pluck('user_id')->unique()->all())->toBe([$editor->id])
        ->and($logs[1]->subject_label)->toBe('Awa Koné')
        ->and($logs[1]->changes)->toBe(['quote' => ['old' => 'Très bien.', 'new' => 'Excellent travail.']]);
});

it('never writes a password or secret to the log', function () {
    activityStaff('admin@ilmaan.test');
    $designer = User::where('email', 'designer@ilmaan.test')->firstOrFail();
    $designer->update(['password' => 'Nouveau-mot-de-passe-1', 'name' => 'Designer renommé']);

    $log = ActivityLog::where('subject_type', User::class)->where('event', 'updated')->sole();
    expect($log->changes['password'])->toBe(['old' => '••••', 'new' => '••••'])
        ->and($log->changes['name']['new'])->toBe('Designer renommé')
        ->and(json_encode($log->changes))->not->toContain('Nouveau-mot-de-passe-1');
});

it('shows the log read-only to those who manage the team only', function () {
    activityStaff('admin@ilmaan.test');
    Testimonial::factory()->create(['entity_id' => $this->creative->id, 'author_name' => 'Awa Koné']);

    livewire(ListActivityLogs::class)->assertOk()->assertSee('Awa Koné')->assertSee('Témoignage');
    $this->get('/admin/activity-logs/create')->assertNotFound();

    activityStaff('designer@ilmaan.test');
    $this->get('/admin/activity-logs')->assertForbidden();
});

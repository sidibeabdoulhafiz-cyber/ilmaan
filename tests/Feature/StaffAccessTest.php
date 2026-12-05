<?php

use App\Filament\Resources\AppSettings\AppSettingResource;
use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Filament\Resources\Entities\Pages\ListEntities;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function staff(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

it('requires multi-factor authentication for the team panel', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getAuthGuard())->toBe('staff')
        ->and($panel->isMultiFactorAuthenticationRequired())->toBeTrue()
        ->and($panel->getMultiFactorAuthenticationProviders())->not->toBeEmpty();
});

it('sends a team member without an authenticator app to the MFA setup', function () {
    $this->actingAs(staff('admin@ilmaan.test'), 'staff')
        ->get('/admin')
        ->assertRedirect(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('opens the panel to an enrolled team member only', function () {
    $admin = staff('admin@ilmaan.test');
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    $this->actingAs($admin, 'staff')->get('/admin')->assertOk();

    $client = staff('client@ilmaan.test');
    expect($client->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
    $this->actingAs($client, 'staff')->get('/admin')->assertForbidden();
});

it('stores the TOTP secret encrypted', function () {
    $admin = staff('admin@ilmaan.test');
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    $raw = DB::table('users')->where('id', $admin->id)->value('app_authentication_secret');
    expect($raw)->not->toBe('JBSWY3DPEHPK3PXP');
});

it('limits a Creative manager to Creative entities and settings', function () {
    $manager = staff('creative@ilmaan.test');
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff');

    $creative = Entity::where('slug', 'creative')->firstOrFail();
    $academy = Entity::where('slug', 'academy')->firstOrFail();

    livewire(ListEntities::class)
        ->assertCanSeeTableRecords([$creative])
        ->assertCanNotSeeTableRecords([$academy]);

    // Content is edited through each entity's page; the raw settings editor is the administrator's.
    livewire(EditEntityContent::class, ['record' => $creative->getRouteKey()])->assertOk();
    livewire(EditEntityContent::class, ['record' => $academy->getRouteKey()])->assertNotFound(); // outside their entity scope
    expect(AppSettingResource::canAccess())->toBeFalse();

    expect($manager->can('update', $creative))->toBeTrue()
        ->and($manager->can('update', $academy))->toBeFalse()
        ->and($manager->can('viewAny', Role::class))->toBeFalse();
});

it('lets the administrator see every entity and manage roles', function () {
    $admin = staff('admin@ilmaan.test');
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(ListEntities::class)->assertCanSeeTableRecords(Entity::all());
    livewire(ListRoles::class)->assertOk();
});

it('never allows deleting the Administrator role', function () {
    $admin = staff('admin@ilmaan.test');
    $adminRole = Role::findByName(Role::ADMIN);
    $editorRole = Role::findByName('editor');

    expect($admin->can('delete', $adminRole))->toBeFalse()
        ->and($admin->can('update', $adminRole))->toBeFalse()
        ->and($admin->can('delete', $editorRole))->toBeTrue()
        ->and($admin->can('delete', $admin))->toBeFalse();
});

it('creates a custom role scoped to an entity without code', function () {
    $academy = Entity::where('slug', 'academy')->firstOrFail();
    $role = Role::create(['name' => 'academy-editor', 'label' => 'Éditeur Academy', 'guard_name' => 'web', 'is_team' => true]);
    $role->givePermissionTo('entities.view', 'settings.update');
    $role->entities()->sync([$academy->id]);

    $user = User::factory()->create();
    $user->assignRole($role);

    expect($user->isTeamMember())->toBeTrue()
        ->and($user->accessibleEntityIds())->toBe([$academy->id])
        ->and($user->can('update', AppSetting::where('entity_id', $academy->id)->first()))->toBeTrue()
        ->and($user->can('update', AppSetting::whereNull('entity_id')->first()))->toBeFalse();
});

<?php

use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
});

it('closes an entity site with the team’s message, while the team, other sites and the client space stay open', function () {
    $this->actingAs($this->manager, 'staff');
    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm(['maintenance.enabled' => true, 'maintenance.message' => 'Nouvelle version du site ce soir.'])
        ->call('save')->assertHasNoFormErrors();

    $this->get('/creative')->assertOk(); // the signed-in team still sees the site
    auth('staff')->logout();

    $this->get('/creative')->assertStatus(503)->assertHeader('Retry-After', '3600')
        ->assertSee('Nouvelle version du site ce soir.')->assertSee('noindex', false);
    $this->get('/creative/brief')->assertStatus(503);
    $this->get('/academy')->assertOk();
    $this->get('/')->assertOk();
    $this->get('/connexion')->assertOk();
});

it('closes only the chosen pages', function () {
    $this->actingAs($this->manager, 'staff');
    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm(['maintenance.pages' => ['/creative/packs/*', '/creative/brief']])->call('save')->assertHasNoFormErrors();
    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm(['maintenance.pages' => ['javascript:alert(1)']])->call('save')->assertHasFormErrors(['maintenance.pages.0']);
    auth('staff')->logout();

    $pack = Pack::query()->published()->where('entity_id', $this->creative->id)->firstOrFail();
    $this->get('/creative/brief')->assertStatus(503);
    $this->get($pack->publicUrl())->assertStatus(503);
    $this->get('/creative')->assertOk();
});

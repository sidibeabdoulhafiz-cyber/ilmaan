<?php

use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\PartnerProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->client = User::where('email', 'client@ilmaan.test')->firstOrFail();
});

it('shows each header link only to the visitors chosen in the admin', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])->fillForm(['header.menu' => [
        ['label' => 'Nos packs', 'url' => '/creative#packs', 'audience' => 'all'],
        ['label' => 'Créer un compte', 'url' => '/inscription', 'audience' => 'guests'],
        ['label' => 'Mes projets', 'url' => '/espace/projets', 'audience' => 'clients'],
        ['label' => 'Kit partenaire', 'url' => '/espace/partenaire', 'audience' => 'partners'],
        ['label' => 'Bientôt en ligne', 'url' => '/sawa', 'audience' => 'nobody'],
    ]])->call('save')->assertHasNoFormErrors();

    $this->get('/creative')->assertSee('Nos packs')->assertSee('Créer un compte')->assertDontSee('Mes projets')->assertDontSee('Kit partenaire');

    $this->actingAs($this->client, 'web');
    $this->get('/creative')->assertSee('Nos packs')->assertDontSee('Créer un compte')->assertSee('Mes projets')->assertDontSee('Kit partenaire');

    PartnerProfile::factory()->active()->create(['user_id' => $this->client->id]);
    $this->get('/creative')->assertSee('Kit partenaire')->assertDontSee('Bientôt en ligne');
    expect(AppSetting::where('entity_id', $this->creative->id)->where('key', 'header')->value('value')['menu'])->toHaveCount(5);
});

it('lets the admin pick the icon of each client bar link and keep a link for partners', function () {
    $nav = [
        ['label' => 'Accueil', 'url' => '/espace', 'icon' => 'heart'],
        ['label' => 'Mes gains', 'url' => '/espace/partenaire', 'audience' => 'partners'],
        ['label' => 'Devenir partenaire', 'url' => '/espace/partenaire', 'audience' => 'non_partners'],
    ];
    $global = AppSetting::whereNull('entity_id')->where('key', 'client')->firstOrFail();
    $global->update(['value' => [...$global->value, 'nav' => $nav]]);

    $this->actingAs($this->client, 'web');
    $page = $this->get('/espace')->assertOk()->assertSee('Devenir partenaire')->assertDontSee('Mes gains')->getContent();
    expect($page)->toContain('M12 20s-7-4.4-7-10'); // the heart icon

    PartnerProfile::factory()->active()->create(['user_id' => $this->client->id]);
    $this->get('/espace')->assertSee('Mes gains')->assertDontSee('Devenir partenaire');
});

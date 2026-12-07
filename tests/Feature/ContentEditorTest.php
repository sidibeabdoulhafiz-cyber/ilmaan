<?php

use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use App\Support\EntitySettings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EntitySeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function setting(?int $entityId, string $key): mixed
{
    return AppSetting::where('entity_id', $entityId)->where('key', $key)->value('value');
}

it('edits an entity’s site content with plain fields and keeps keys the form does not show', function () {
    AppSetting::where('entity_id', $this->creative->id)->where('key', 'hero')->firstOrFail()
        ->update(['value' => [...setting($this->creative->id, 'hero'), 'arabic_name' => 'kept']]);
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->assertSchemaStateSet(['hero.title' => 'Branding et identité visuelle'])
        ->fillForm([
            'hero.title' => 'Des marques qui marquent',
            'header.menu' => [['label' => 'Packs', 'url' => '/creative#packs'], ['label' => 'Contact', 'url' => '#contact']],
            'texts.brief.title' => 'Racontez-nous tout',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(setting($this->creative->id, 'hero'))->toMatchArray(['title' => 'Des marques qui marquent', 'arabic_name' => 'kept'])
        ->and(setting($this->creative->id, 'header')['menu'])->toBe([
            ['label' => 'Packs', 'url' => '/creative#packs', 'audience' => null], ['label' => 'Contact', 'url' => '#contact', 'audience' => null],
        ]);

    $this->get('/creative')->assertSee('Des marques qui marquent');
    $this->get('/creative/brief')->assertSee('Racontez-nous tout');
});

it('refuses unsafe links and colours', function () {
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm([
            'header.menu' => [['label' => 'Piège', 'url' => 'javascript:alert(1)']],
            'theme.primary' => 'red;}body{display:none',
        ])
        ->call('save')
        ->assertHasFormErrors(['header.menu.0.url', 'theme.primary']);
});

it('edits the group-wide settings from the portal, for staff who reach every entity only', function () {
    $portal = Entity::where('is_portal', true)->firstOrFail();
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditEntityContent::class, ['record' => $portal->getRouteKey()])
        ->fillForm(['global.billing.deposit_percent' => 40, 'global.labels.account' => 'Mon espace'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(setting(null, 'billing'))->toMatchArray(['deposit_percent' => 40, 'quote_validity_days' => 14])
        ->and((new EntitySettings($this->creative))->get('labels.account'))->toBe('Mon espace');
});

it('never overwrites admin edits when the starting data is seeded again', function () {
    AppSetting::where('entity_id', $this->creative->id)->where('key', 'hero')->firstOrFail()
        ->update(['value' => ['title' => 'Modifié dans l’admin']]);

    $this->seed(EntitySeeder::class);

    expect(setting($this->creative->id, 'hero'))->toBe(['title' => 'Modifié dans l’admin']);
});

it('gives each entity its own tab icon, a logo for the dark footer and its own corner and button style', function () {
    Storage::fake('site');
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm([
            'header.favicon' => UploadedFile::fake()->image('icon.png', 512, 512),
            'header.logo_dark' => UploadedFile::fake()->image('logo-clair.png', 400, 120),
            'theme.radius' => '1rem', 'theme.btn-radius' => '999px',
        ])->call('save')->assertHasNoFormErrors();

    $header = setting($this->creative->id, 'header');
    $this->get('/creative')->assertOk()
        ->assertSee('<link rel="icon" type="image/png" href="'.$header['favicon'].'">', false)
        ->assertSee('<img src="'.$header['logo_dark'].'"', false)
        ->assertSee('--ilm-radius:1rem;', false)->assertSee('--ilm-btn-radius:999px;', false);
    $this->get('/academy')->assertDontSee($header['favicon'], false);

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm(['theme.btn-radius' => '1px;}body{display:none'])->call('save')->assertHasFormErrors(['theme.btn-radius']);
});

it('turns on dark mode per entity, following the visitor’s device, with the logo made for dark backgrounds', function () {
    Storage::fake('site');
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');
    $this->get('/creative')->assertDontSee('data-dark', false);

    livewire(EditEntityContent::class, ['record' => $this->creative->getRouteKey()])
        ->fillForm([
            'theme.dark_mode' => 'auto',
            'header.logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            'header.logo_dark' => UploadedFile::fake()->image('logo-clair.png', 200, 200),
        ])->call('save')->assertHasNoFormErrors();

    $header = setting($this->creative->id, 'header');
    $this->get('/creative')->assertOk()->assertSee('<html lang="fr" class="h-full"  data-dark >', false)
        ->assertSee('<source media="(prefers-color-scheme: dark)" srcset="'.$header['logo_dark'].'">', false);
    $this->get('/academy')->assertDontSee('data-dark', false);
});

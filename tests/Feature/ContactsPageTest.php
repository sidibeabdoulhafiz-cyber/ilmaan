<?php

use App\Filament\Pages\ContactsPage;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

it('lets the admin edit the contacts of the group and of every entity on one screen', function () {
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(ContactsPage::class)
        ->assertSchemaStateSet(['entity_'.$this->creative->id.'.whatsapp' => '+225 07 16 64 05 78'])
        ->fillForm([
            'group.email' => 'contact@ilmaan.ci',
            'group.phones' => ['+225 27 22 00 00 00'],
            'entity_'.$this->creative->id.'.email' => 'creative@ilmaan.ci',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(AppSetting::whereNull('entity_id')->where('key', 'contacts')->value('value'))->toMatchArray(['email' => 'contact@ilmaan.ci'])
        ->and(AppSetting::where('entity_id', $this->creative->id)->where('key', 'contacts')->value('value'))
        ->toMatchArray(['email' => 'creative@ilmaan.ci', 'whatsapp' => '+225 07 16 64 05 78']);

    // Creative keeps its own address; Academy, with none, shows the group's.
    $this->get('/creative')->assertSee('creative@ilmaan.ci')->assertDontSee('contact@ilmaan.ci');
    $this->get('/academy')->assertSee('contact@ilmaan.ci')->assertSee('+225 27 22 00 00 00');
});

it('refuses invalid contacts', function () {
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(ContactsPage::class)
        ->fillForm(['group.email' => 'pas-un-email', 'group.map_url' => 'javascript:alert(1)'])
        ->call('save')
        ->assertHasFormErrors(['group.email', 'group.map_url']);
});

it('shows a single-entity manager only their entity, never the group contacts', function () {
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(ContactsPage::class)
        ->assertFormFieldExists('entity_'.$this->creative->id.'.email')
        ->assertFormFieldDoesNotExist('entity_'.$this->academy->id.'.email')
        ->assertFormFieldDoesNotExist('group.email');
});

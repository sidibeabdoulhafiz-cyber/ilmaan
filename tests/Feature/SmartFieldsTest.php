<?php

use App\Filament\Pages\ContactsPage;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');
});

it('shows example placeholders on back-office fields', function () {
    livewire(CreatePost::class)
        ->assertSeeHtml('placeholder="Saisissez un titre court et clair"')
        ->assertSeeHtml('placeholder="ex. identite-visuelle"')
        ->assertSee('Lettres minuscules, chiffres et tirets');

    livewire(ContactsPage::class)
        ->assertSeeHtml('placeholder="nom@exemple.com"')
        ->assertSeeHtml('placeholder="+225 07 00 00 00 00"');
});

it('flags a badly formatted value as soon as the field is left, before saving', function () {
    livewire(ContactsPage::class)
        ->fillForm(['group.email' => 'not-an-email'])
        ->assertHasFormErrors(['group.email'])
        ->fillForm(['group.email' => 'contact@ilmaan.ci', 'group.whatsapp' => 'abc'])
        ->assertHasFormErrors(['group.whatsapp'])
        ->assertSee('Numéro attendu, par exemple +225 07 00 00 00 00.')
        ->assertHasNoFormErrors(['group.email']);
});

it('refuses a link that is neither a site page nor a full address', function () {
    livewire(ContactsPage::class)
        ->fillForm(['group.map_url' => 'javascript:alert(1)'])
        ->assertHasFormErrors(['group.map_url']);
});

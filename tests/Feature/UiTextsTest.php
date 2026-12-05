<?php

use App\Filament\Pages\UiTextsPage;
use App\Models\AppSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('rewords interface texts from the admin, and an emptied field brings the original back', function () {
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(UiTextsPage::class)
        ->fillForm(['auth_ui.login_title' => 'Bon retour parmi nous', 'emails.payment_subject' => 'Merci ! Facture :number réglée'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/connexion')->assertSee('Bon retour parmi nous');
    expect(__('emails.payment_subject', ['number' => 'F-1']))->toBe('Merci ! Facture F-1 réglée');

    livewire(UiTextsPage::class)->fillForm(['auth_ui.login_title' => ''])->call('save')->assertHasNoFormErrors();

    expect(__('auth_ui.login_title'))->toBe('Connexion')
        ->and(AppSetting::whereNull('entity_id')->where('key', 'ui_texts')->value('value'))
        ->toBe(['emails' => ['payment_subject' => 'Merci ! Facture :number réglée']]);
});

it('refuses a text that loses or invents a :word', function () {
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(UiTextsPage::class)
        ->fillForm(['client.invoice_title' => 'Votre facture', 'client.amount' => 'Total :total'])
        ->call('save')
        ->assertHasFormErrors(['client.invoice_title', 'client.amount']);
});

it('is reserved to staff who manage settings for the whole group', function () {
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(UiTextsPage::class)->assertForbidden();
});

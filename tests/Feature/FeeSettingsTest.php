<?php

use App\Filament\Components\PriceHelper;
use App\Filament\Pages\FeeSettingsPage;
use App\Models\FeeSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lets the administrator edit fee settings, stored as rates', function () {
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(FeeSettingsPage::class)
        ->assertSet('data.collection_rate', 3.9)
        ->set('data.collection_rate', 3.5)
        ->call('save')
        ->assertHasNoErrors();

    expect(FeeSetting::current()->collection_rate)->toBe(0.035);
});

it('hides fee settings from a content manager', function () {
    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $this->actingAs($manager, 'staff');

    expect(FeeSettingsPage::canAccess())->toBeFalse();
});

it('computes the price helper figures with the stored settings', function () {
    $f = PriceHelper::figures(1000);

    expect($f['collection'])->toBe(39)
        ->and($f['small'])->toBeTrue()
        ->and($f['suggestions']['exact']['price'])->toBe(1082)
        ->and($f['suggestions']['step']['price'])->toBe(1100)
        ->and($f['suggestions']['hundred']['price'])->toBe(1100)
        ->and($f['suggestions']['thousand']['price'])->toBe(2000)
        ->and($f['suggestions']['exact']['net'])->toBeGreaterThanOrEqual(1000);
});

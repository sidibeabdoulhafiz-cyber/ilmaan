<?php

use App\Filament\Pages\AdminGuide;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('lets anyone read the client guide on the site and download it as PDF', function () {
    $this->get('/')->assertSee(route('guide.show'), false);
    $this->get(route('guide.show'))->assertOk()->assertSee('Créer votre compte')->assertSee('id="section-1"', false);

    $pdf = $this->get(route('guide.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->headers->get('content-disposition'))->toContain('guide-utilisation-ilmaan.pdf');
});

it('keeps the team guide inside the back office', function () {
    $this->get(route('admin.guide.pdf'))->assertRedirect();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $designer = User::where('email', 'designer@ilmaan.test')->firstOrFail();
    $designer->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($designer, 'staff');

    livewire(AdminGuide::class)->assertOk()->assertSee('Se connecter')->assertSee('Télécharger en PDF');
    $this->get(route('admin.guide.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
});

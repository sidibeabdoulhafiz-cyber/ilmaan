<?php

use App\Enums\QuoteStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Filament\Resources\Quotes\Pages\ListQuotes;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

it('creates a numbered quote whose total is computed from the lines, then sends it', function () {
    $client = User::factory()->create();
    $this->actingAs($this->admin, 'staff');

    livewire(CreateQuote::class)
        ->fillForm([
            'entity_id' => $this->creative->id,
            'user_id' => $client->id,
            'deposit_percent' => 50,
            'lines' => [
                ['label' => 'Logo', 'quantity' => 1, 'unit_price' => 150000],
                ['label' => 'Cartes de visite', 'quantity' => 2, 'unit_price' => 25000],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $quote = Quote::sole();
    expect($quote->number)->toBe('DEV-'.now()->format('Y').'-0001')->and($quote->total)->toBe(200000);

    livewire(ListQuotes::class)->callAction(TestAction::make('send')->table($quote));
    expect($quote->fresh()->status)->toBe(QuoteStatus::Sent)->and($quote->fresh()->valid_until)->not->toBeNull();
});

it('scopes payments to the entities of the staff member', function () {
    $academy = Entity::where('slug', 'academy')->firstOrFail();
    $mine = Payment::factory()->for(Invoice::factory()->state(['entity_id' => $this->creative->id]))->create();
    $other = Payment::factory()->for(Invoice::factory()->state(['entity_id' => $academy->id]))->create();

    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->givePermissionTo('payments.view');
    $this->actingAs($manager, 'staff');

    livewire(ListPayments::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other]);
});

it('exports payments as CSV for the administrator only', function () {
    Payment::factory()->create();
    $this->actingAs($this->admin, 'staff');

    livewire(ListPayments::class)->assertActionVisible('export')->callAction('export')->assertFileDownloaded();

    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->givePermissionTo('payments.view');
    $this->actingAs($manager, 'staff');
    livewire(ListPayments::class)->assertActionHidden('export');
});

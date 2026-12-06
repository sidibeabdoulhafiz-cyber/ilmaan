<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProofStatus;
use App\Filament\Resources\PaymentProofs\Pages\ListPaymentProofs;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\PaymentProof;
use App\Models\User;
use App\Notifications\PaymentProofRejected;
use App\Notifications\PaymentProofSubmitted;
use App\Notifications\PaymentReceived;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Notification::fake();
    $this->client = User::factory()->create();
    $this->client->markEmailAsVerified();
    $this->invoice = Invoice::factory()->create([
        'user_id' => $this->client->id, 'entity_id' => Entity::where('slug', 'creative')->value('id'), 'amount' => 50000, 'status' => InvoiceStatus::Unpaid,
    ]);
});

function transferOption(bool $enabled): void
{
    AppSetting::whereNull('entity_id')->where('key', 'manual_payment')->firstOrFail()->update(['value' => [
        'enabled' => $enabled, 'accounts' => [['operator' => 'wave', 'number' => '+225 07 00 00 00 01', 'holder' => 'ILMAAN']], 'instructions' => null,
    ]]);
}

function sendProof(string $reference = 'TX 12345'): TestResponse
{
    return test()->post(route('client.invoices.proof', test()->invoice), [
        'operator' => 'wave', 'reference' => $reference, 'screenshot' => UploadedFile::fake()->image('recu.jpg', 600, 1200),
    ]);
}

it('offers the transfer only when switched on with a number', function () {
    $this->actingAs($this->client)->get(route('client.invoices.show', $this->invoice))->assertOk()->assertDontSee('Payer par transfert');
    sendProof()->assertSessionHasErrors('reference');

    transferOption(true);
    $this->get(route('client.invoices.show', $this->invoice))->assertSee('Payer par transfert Mobile Money')->assertSee('+225 07 00 00 00 01');
});

it('records a proof, alerts the payment team, and refuses a second one or a reused reference', function () {
    transferOption(true);
    $this->actingAs($this->client);

    sendProof()->assertRedirect(route('client.invoices.show', $this->invoice));
    $proof = PaymentProof::sole();
    expect($proof)->reference->toBe('TX12345')->amount->toBe(50000)->status->toBe(ProofStatus::Pending)
        ->and($this->invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid);
    Storage::disk('local')->assertExists($proof->screenshot_path);
    Notification::assertSentTo(User::where('email', 'admin@ilmaan.test')->first(), PaymentProofSubmitted::class);
    Notification::assertNotSentTo($this->client, PaymentProofSubmitted::class);

    sendProof('OTHER1')->assertSessionHasErrors('reference');
    $this->get(route('client.invoices.show', $this->invoice))->assertSee('nous le vérifions');

    // Another client cannot send a proof for this invoice, nor see the receipt.
    $this->actingAs(User::factory()->create())->post(route('client.invoices.proof', $this->invoice), [
        'operator' => 'wave', 'reference' => 'X1234', 'screenshot' => UploadedFile::fake()->image('r.jpg'),
    ])->assertForbidden();
});

it('lets the manager accept a checked transfer: the invoice is paid like any payment', function () {
    transferOption(true);
    $this->actingAs($this->client);
    sendProof();
    $proof = PaymentProof::sole();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');
    $this->get(route('admin.payment-proofs.file', $proof))->assertOk();
    livewire(ListPaymentProofs::class)->assertCanSeeTableRecords([$proof])->callTableAction('approve', $proof);

    expect($proof->fresh())->status->toBe(ProofStatus::Approved)->reviewed_by->toBe($admin->id)
        ->and($this->invoice->fresh())->status->toBe(InvoiceStatus::Paid)
        ->and($this->invoice->payments()->sole())->gateway->toBe('manual')->status->toBe(PaymentStatus::Success)->amount->toBe(50000);
    Notification::assertSentTo($this->client, PaymentReceived::class);
});

it('lets the manager refuse with a reason; the client may then send another proof', function () {
    transferOption(true);
    $this->actingAs($this->client);
    sendProof();
    $proof = PaymentProof::sole();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');
    livewire(ListPaymentProofs::class)->callTableAction('reject', $proof, ['reason' => 'Aucun transfert reçu.']);

    expect($proof->fresh())->status->toBe(ProofStatus::Rejected)->rejection_reason->toBe('Aucun transfert reçu.')
        ->and($this->invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid);
    Notification::assertSentTo($this->client, PaymentProofRejected::class);

    $this->actingAs($this->client)->get(route('client.invoices.show', $this->invoice))->assertSee('Aucun transfert reçu.');
    sendProof('TX99999')->assertSessionHasNoErrors();
});

it('keeps receipts away from staff without payment rights', function () {
    transferOption(true);
    $this->actingAs($this->client);
    sendProof();
    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    $this->actingAs($manager, 'staff')->get(route('admin.payment-proofs.file', PaymentProof::sole()))->assertForbidden();
});

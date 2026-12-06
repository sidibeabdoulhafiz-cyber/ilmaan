<?php

use App\Actions\Credit\RecordCredit;
use App\Enums\CreditReason;
use App\Enums\InvoiceStatus;
use App\Enums\LicenseStatus;
use App\Enums\RewardGrantStatus;
use App\Events\InvoicePaid;
use App\Models\CreditLedgerEntry;
use App\Models\DigitalProduct;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProductLicense;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardGrant;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->client = User::factory()->create();
    $this->invoice = Invoice::factory()->create([
        'user_id' => $this->client->id, 'entity_id' => Entity::where('slug', 'creative')->value('id'), 'amount' => 20000,
    ]);
});

/** An acquired referral reward, so credit is backed by a grant as in real life. */
function earnedCredit(User $user, int $amount, ?int $validityDays = null): RewardGrant
{
    $referral = Referral::factory()->create(['referral_code_id' => ReferralCode::forUser($user)->id]);
    $grant = RewardGrant::factory()->create([
        'referral_id' => $referral->id, 'user_id' => $user->id, 'amount' => $amount, 'remaining' => $amount,
        'status' => RewardGrantStatus::Acquired, 'expires_at' => $validityDays ? now()->addDays($validityDays) : null,
    ]);
    app(RecordCredit::class)($user, $amount, CreditReason::ReferralReward, grant: $grant);

    return $grant;
}

it('deducts credit from an invoice and has the rest paid online', function () {
    $later = earnedCredit($this->client, 3000);
    $sooner = earnedCredit($this->client, 2000, 30);

    $this->actingAs($this->client)->get(route('client.invoices.show', $this->invoice))
        ->assertSee('Déduire '.Money::fcfa(5000).' de cette facture');
    $this->post(route('client.invoices.credit', $this->invoice))->assertRedirect(route('client.invoices.show', $this->invoice));

    expect($this->invoice->fresh())->credit_used->toBe(5000)->status->toBe(InvoiceStatus::Unpaid)
        ->and($this->invoice->fresh()->amountDue())->toBe(15000)
        ->and(CreditLedgerEntry::balanceOf($this->client))->toBe(0)
        ->and(CreditLedgerEntry::latest('id')->first())->reason->toBe(CreditReason::InvoicePayment)->amount->toBe(-5000)
        ->and($sooner->fresh()->status)->toBe(RewardGrantStatus::Used)
        ->and($later->fresh()->status)->toBe(RewardGrantStatus::Used);

    // Only the rest goes to the payment page.
    $this->post(route('client.invoices.pay', $this->invoice));
    $payment = Payment::sole();
    expect($payment->amount)->toBe(15000);
    $this->post(route('fake-checkout.complete', $payment->provider_session_id), ['outcome' => 'success']);
    expect($this->invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
    $this->get(route('client.invoices.receipt', $this->invoice))->assertOk();
});

it('settles the invoice at once when the credit covers it, and spends rewards soonest-expiring first', function () {
    Event::fake([InvoicePaid::class]);
    $noExpiry = earnedCredit($this->client, 15000);
    $expiring = earnedCredit($this->client, 10000, 10);

    $this->actingAs($this->client)->post(route('client.invoices.credit', $this->invoice));

    expect($this->invoice->fresh())->status->toBe(InvoiceStatus::Paid)->credit_used->toBe(20000)
        ->and(CreditLedgerEntry::balanceOf($this->client))->toBe(5000)
        ->and($expiring->fresh())->status->toBe(RewardGrantStatus::Used)->remaining->toBe(0)
        ->and($noExpiry->fresh())->status->toBe(RewardGrantStatus::Acquired)->remaining->toBe(5000);
    Event::assertDispatched(InvoicePaid::class);
    $this->assertDatabaseCount('payments', 0);
});

it('delivers a product paid entirely with credit', function () {
    $product = DigitalProduct::factory()->create(['entity_id' => Entity::where('slug', 'academy')->value('id'), 'price' => 5000]);
    earnedCredit($this->client, 5000);

    $this->actingAs($this->client)->post(route('client.products.buy.store', $product));
    $license = ProductLicense::sole();
    $this->post(route('client.invoices.credit', $license->invoice));

    expect($license->fresh()->status)->toBe(LicenseStatus::Active);
});

it('refuses credit without balance, on another client’s invoice, or while a checkout is open', function () {
    $this->actingAs($this->client)->post(route('client.invoices.credit', $this->invoice))
        ->assertSessionHasErrors(['credit' => 'Vous n’avez pas de crédit à utiliser.']);

    earnedCredit($this->client, 1000);
    $this->post(route('client.invoices.pay', $this->invoice));
    $this->post(route('client.invoices.credit', $this->invoice))->assertSessionHasErrors('credit');
    expect($this->invoice->fresh()->credit_used)->toBe(0);

    $other = User::factory()->create();
    earnedCredit($other, 1000);
    $this->actingAs($other)->post(route('client.invoices.credit', $this->invoice))->assertForbidden();
});

it('gives the credit back when the invoice is cancelled', function () {
    earnedCredit($this->client, 4000);
    $this->actingAs($this->client)->post(route('client.invoices.credit', $this->invoice));
    expect(CreditLedgerEntry::balanceOf($this->client))->toBe(0);

    $this->invoice->fresh()->forceFill(['status' => InvoiceStatus::Cancelled])->save();
    $this->invoice->fresh()->forceFill(['due_at' => now()])->save();

    expect(CreditLedgerEntry::balanceOf($this->client))->toBe(4000)
        ->and(CreditLedgerEntry::where('reason', CreditReason::InvoiceCancelled->value)->count())->toBe(1);
});

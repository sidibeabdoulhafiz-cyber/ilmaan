<?php

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\PaymentReceived;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->client = User::factory()->create();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function sentQuote(User $client, Entity $entity, int $price = 300000): Quote
{
    return Quote::factory()->sent()->withLine($price)->create(['user_id' => $client->id, 'entity_id' => $entity->id]);
}

function signedFakeWebhook(array $body, ?int $timestamp = null, string $secret = 'local-fake-gateway-secret'): array
{
    $raw = json_encode($body);
    $timestamp ??= time();

    return [$raw, [
        'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$raw, $secret),
        'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'CONTENT_TYPE' => 'application/json',
    ]];
}

it('issues one deposit invoice when the client accepts a quote, even on a double submit', function () {
    $quote = sentQuote($this->client, $this->creative);

    $this->actingAs($this->client)->post(route('client.quotes.accept', $quote))->assertRedirect();
    $this->actingAs($this->client)->post(route('client.quotes.accept', $quote))->assertForbidden();

    $invoice = Invoice::sole();
    expect($quote->fresh()->status)->toBe(QuoteStatus::Accepted)
        ->and($invoice->kind)->toBe(InvoiceKind::Deposit)
        ->and($invoice->amount)->toBe(150000)
        ->and($invoice->number)->toBe('FAC-'.now()->format('Y').'-0001');
});

it('never shows a client the documents of another client, nor draft quotes', function () {
    $other = User::factory()->create();
    $quote = sentQuote($other, $this->creative);
    $invoice = Invoice::factory()->create(['user_id' => $other->id, 'entity_id' => $this->creative->id]);
    $draft = Quote::factory()->withLine()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]);

    $this->actingAs($this->client)->get(route('client.quotes.show', $quote))->assertForbidden();
    $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertForbidden();
    $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice))->assertForbidden();
    $this->actingAs($this->client)->get(route('client.quotes.show', $draft))->assertForbidden();
    $this->actingAs($this->client)->get(route('client.billing'))->assertOk()->assertDontSee($invoice->number);
});

it('does not let the administrator pay or accept on behalf of a client', function () {
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $invoice = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]);

    $this->actingAs($admin)->post(route('client.invoices.pay', $invoice))->assertForbidden();
    expect(Payment::count())->toBe(0);
});

it('reuses the pending checkout when the client clicks pay twice', function () {
    $invoice = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id, 'amount' => 120000]);

    $first = $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice));
    $second = $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice));

    $payment = Payment::sole();
    $first->assertRedirect($payment->checkout_url);
    $second->assertRedirect($payment->checkout_url);
    expect($payment->amount)->toBe(120000)->and($payment->status)->toBe(PaymentStatus::Pending);
});

it('runs the whole sandbox journey: pay, signed webhook, verified status, receipt', function () {
    $quote = sentQuote($this->client, $this->creative, 200000);
    $this->actingAs($this->client)->post(route('client.quotes.accept', $quote));
    $invoice = Invoice::sole();

    $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice));
    $payment = Payment::sole();

    $this->get($payment->checkout_url)->assertOk()->assertSee('Simuler un paiement réussi');
    $this->post(route('fake-checkout.complete', $payment->provider_session_id), ['outcome' => 'success'])
        ->assertRedirect(route('client.payments.return', $payment));

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Success)
        ->and($payment->fresh()->verified_at)->not->toBeNull()
        ->and(PaymentEvent::sole()->processed_at)->not->toBeNull();
    Notification::assertSentToTimes($this->client, PaymentReceived::class, 1);

    $this->actingAs($this->client)->get(route('client.payments.return', $payment))->assertOk()->assertSee('Paiement confirmé');
    $this->actingAs($this->client)->get(route('client.invoices.receipt', $invoice))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('keeps the invoice unpaid when the payment fails', function () {
    $invoice = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]);
    $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice));
    $payment = Payment::sole();

    $this->post(route('fake-checkout.complete', $payment->provider_session_id), ['outcome' => 'failure']);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Failed);
    $this->actingAs($this->client)->get(route('client.invoices.receipt', $invoice))->assertNotFound();
});

it('rejects webhooks with a bad signature or an old timestamp, and ignores duplicates', function () {
    $body = ['event' => 'transaction.success', 'data' => ['id' => 'fake_pay_x']];

    [$raw, $server] = signedFakeWebhook($body, secret: 'wrong');
    $this->call('POST', '/webhooks/paiement/fake', [], [], [], $server, $raw)->assertUnauthorized();

    [$raw, $server] = signedFakeWebhook($body, time() - 301);
    $this->call('POST', '/webhooks/paiement/fake', [], [], [], $server, $raw)->assertUnauthorized();

    [$raw, $server] = signedFakeWebhook($body);
    $this->call('POST', '/webhooks/paiement/fake', [], [], [], $server, $raw)->assertOk();
    $this->call('POST', '/webhooks/paiement/fake', [], [], [], $server, $raw)->assertOk()->assertJson(['message' => 'duplicate']);

    expect(PaymentEvent::count())->toBe(1);
    $this->call('POST', '/webhooks/paiement/unknown', [], [], [], $server, $raw)->assertNotFound();
});

it('never marks an invoice paid from the webhook body alone', function () {
    $invoice = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]);
    $this->actingAs($this->client)->post(route('client.invoices.pay', $invoice));
    $payment = Payment::sole();

    // Forged "success" while the provider still reports the payment as pending.
    [$raw, $server] = signedFakeWebhook(['event' => 'transaction.success', 'data' => ['id' => $payment->provider_payment_id]]);
    $this->call('POST', '/webhooks/paiement/fake', [], [], [], $server, $raw)->assertOk();

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

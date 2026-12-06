<?php

use App\Enums\CreditReason;
use App\Enums\QuoteStatus;
use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\CreditLedgerEntry;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\BirthdayOffer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->client = User::factory()->create();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function loyalty(array $values): void
{
    $setting = AppSetting::whereNull('entity_id')->where('key', 'loyalty')->firstOrFail();
    $setting->update(['value' => array_merge((array) $setting->value, $values)]);
}

function payOnline(User $client, Invoice $invoice): void
{
    test()->actingAs($client, 'web')->post(route('client.invoices.pay', $invoice));
    test()->post(route('fake-checkout.complete', Payment::where('invoice_id', $invoice->id)->latest('id')->first()->provider_session_id), ['outcome' => 'success']);
}

it('gives nothing while loyalty is off', function () {
    payOnline($this->client, Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]));

    expect(CreditLedgerEntry::count())->toBe(0);
});

it('returns a share of each online payment as credit, never on the part paid with credit', function () {
    loyalty(['cashback_enabled' => true, 'cashback_percent' => 5, 'cashback_validity_days' => 60]);
    $first = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id, 'amount' => 100000]);
    payOnline($this->client, $first);
    expect(CreditLedgerEntry::balanceOf($this->client))->toBe(5000)
        ->and(CreditLedgerEntry::sole()->reason)->toBe(CreditReason::Loyalty);

    // 5 000 of credit used on a 20 000 invoice: the loyalty credit is on the 15 000 paid online.
    $second = Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id, 'amount' => 20000]);
    $this->post(route('client.invoices.credit', $second));
    payOnline($this->client, $second);
    expect(CreditLedgerEntry::balanceOf($this->client))->toBe(750);

    // It expires like any credit.
    $this->travel(61)->days();
    $this->artisan('referrals:release');
    expect(CreditLedgerEntry::balanceOf($this->client))->toBe(0);
});

it('emails a personal birthday code, once a year, usable only by its owner', function () {
    loyalty(['birthday_enabled' => true, 'birthday_percent' => 15, 'birthday_validity_days' => 30]);
    $this->actingAs($this->client)->post(route('client.birthday'), ['birth_date' => now()->subYears(25)->format('Y-m-d')])->assertSessionHasNoErrors();

    $this->artisan('loyalty:birthdays')->assertSuccessful();
    $this->artisan('loyalty:birthdays');
    $coupon = Coupon::sole();
    expect($coupon->user_id)->toBe($this->client->id)->and($coupon->value)->toBe(15);
    Notification::assertSentTo($this->client, BirthdayOffer::class, fn (BirthdayOffer $n): bool => $n->coupon->is($coupon));

    $other = User::factory()->create();
    $quote = Quote::factory()->create(['user_id' => $other->id, 'entity_id' => $this->creative->id, 'status' => QuoteStatus::Sent]);
    $this->actingAs($other)->post(route('client.quotes.coupon', $quote), ['code' => $coupon->code])->assertSessionHasErrors(['code' => 'Ce code est personnel.']);

    $mine = Quote::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id, 'status' => QuoteStatus::Sent]);
    $this->actingAs($this->client)->post(route('client.quotes.coupon', $mine), ['code' => $coupon->code])->assertSessionHasNoErrors();
});

it('shows the birthday field only when the offer is on', function () {
    $this->actingAs($this->client)->get(route('client.referrals'))->assertDontSee('Date de naissance');
    loyalty(['birthday_enabled' => true, 'birthday_percent' => 10]);
    $this->get(route('client.referrals'))->assertSee('Date de naissance');
    $this->post(route('client.birthday'), ['birth_date' => now()->addDay()->format('Y-m-d')])->assertSessionHasErrors('birth_date');
});

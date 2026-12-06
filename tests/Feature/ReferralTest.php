<?php

use App\Actions\Credit\RecordCredit;
use App\Enums\CreditReason;
use App\Enums\InvoiceStatus;
use App\Enums\ReferralStatus;
use App\Enums\RewardBeneficiary;
use App\Enums\RewardGrantStatus;
use App\Enums\RewardKind;
use App\Filament\Resources\Referrals\Pages\ListReferrals;
use App\Filament\Resources\RewardGrants\Pages\ManageRewardGrants;
use App\Filament\Resources\RewardRules\Pages\ManageRewardRules;
use App\Models\AppSetting;
use App\Models\CreditLedgerEntry;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardGrant;
use App\Models\RewardRule;
use App\Models\User;
use App\Notifications\RewardAcquired;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->referrer = User::factory()->create(['name' => 'Amina Traoré', 'phone' => '+2250701020304']);
    $this->code = ReferralCode::forUser($this->referrer);
});

function signUp(array $extra = [], ?string $ip = null): User
{
    test()->withServerVariables(['REMOTE_ADDR' => $ip ?? fake()->unique()->ipv4()])->post(route('register'), array_merge([
        'name' => 'Koffi Yao', 'email' => 'koffi@example.ci', 'password' => 'Un-mot-de-passe-solide-2026',
        'password_confirmation' => 'Un-mot-de-passe-solide-2026', 'terms' => '1',
    ], $extra))->assertRedirect();
    auth('web')->logout();

    $user = User::where('email', $extra['email'] ?? 'koffi@example.ci')->firstOrFail();
    $user->markEmailAsVerified();

    return $user;
}

function payInvoice(User $client, Entity $entity, int $amount = 100000): Invoice
{
    $invoice = Invoice::factory()->create(['user_id' => $client->id, 'entity_id' => $entity->id, 'amount' => $amount]);
    test()->actingAs($client, 'web')->post(route('client.invoices.pay', $invoice));
    test()->post(route('fake-checkout.complete', Payment::where('invoice_id', $invoice->id)->sole()->provider_session_id), ['outcome' => 'success']);
    auth('web')->logout();

    return $invoice->refresh();
}

function referralSetting(array $values): void
{
    $setting = AppSetting::whereNull('entity_id')->where('key', 'referral')->firstOrFail();
    $setting->update(['value' => array_merge((array) $setting->value, $values)]);
}

it('rewards a referral as credit after the referee’s first payment and the safety delay', function () {
    RewardRule::factory()->create(['name' => 'Parrain', 'amount' => 5000]);
    RewardRule::factory()->create(['name' => 'Bienvenue', 'beneficiary' => RewardBeneficiary::Referee, 'kind' => RewardKind::Commission, 'amount' => null, 'percent' => 10, 'max_amount' => 8000]);

    // The link counts one visit per visitor, then opens the sign-up form with the code filled in.
    $this->get(route('referral.visit', strtolower($this->code->code)))->assertRedirect(route('register'));
    $this->get(route('referral.visit', $this->code->code));
    expect($this->code->fresh()->clicks)->toBe(1);
    $this->get(route('register'))->assertSee('value="'.$this->code->code.'"', false);

    $referee = signUp();
    $referral = Referral::sole();
    expect($referral->referrer_id)->toBe($this->referrer->id)->and($referral->status)->toBe(ReferralStatus::Registered);

    // Nothing is earned before the payment, then the rewards wait for the 7-day delay.
    $invoice = payInvoice($referee, $this->creative, 100000);
    expect($referral->fresh())->status->toBe(ReferralStatus::Qualified)->qualifying_invoice_id->toBe($invoice->id);
    expect(RewardGrant::where('user_id', $this->referrer->id)->sole())->amount->toBe(5000)->status->toBe(RewardGrantStatus::Pending);
    expect(RewardGrant::where('user_id', $referee->id)->sole()->amount)->toBe(8000); // 10 % capped

    $this->travel(6)->days();
    $this->artisan('referrals:release')->assertSuccessful();
    expect(CreditLedgerEntry::balanceOf($this->referrer))->toBe(0);

    $this->travel(2)->days();
    $this->artisan('referrals:release')->assertSuccessful();
    expect(CreditLedgerEntry::balanceOf($this->referrer))->toBe(5000)
        ->and(CreditLedgerEntry::balanceOf($referee))->toBe(8000)
        ->and(CreditLedgerEntry::where('user_id', $this->referrer->id)->sole()->reason)->toBe(CreditReason::ReferralReward)
        ->and($referral->fresh()->status)->toBe(ReferralStatus::Rewarded);
    Notification::assertSentTo($this->referrer, RewardAcquired::class);

    $this->actingAs($this->referrer, 'web')->get(route('client.referrals'))->assertOk()
        ->assertSee($this->code->code)->assertSee(Money::fcfa(5000))->assertSee('Parrainage de Koffi')->assertSee('wa.me', false);

    // Only the first complete payment counts.
    payInvoice($referee, $this->creative, 50000);
    expect(RewardGrant::count())->toBe(2);
});

it('keeps the code typed at sign-up and refuses an unknown one', function () {
    $this->post(route('register'), [
        'name' => 'Inès', 'email' => 'ines@example.ci', 'password' => 'Un-mot-de-passe-solide-2026',
        'password_confirmation' => 'Un-mot-de-passe-solide-2026', 'terms' => '1', 'referral_code' => 'NOPE123',
    ])->assertSessionHasErrors(['referral_code' => 'Ce code de parrainage n’existe pas. Vérifiez-le ou laissez le champ vide.']);

    signUp(['referral_code' => ' '.strtolower($this->code->code).' ']);
    expect(Referral::sole()->referrer_id)->toBe($this->referrer->id);
});

it('refuses a sign-up from the referrer’s own browser and keeps it in the log', function () {
    RewardRule::factory()->create();
    $this->actingAs($this->referrer, 'web')->get(route('client.referrals'))->assertCookie(ReferralCode::DEVICE_COOKIE, $this->code->code);
    auth('web')->logout();

    $this->withCookie(ReferralCode::DEVICE_COOKIE, $this->code->code);
    $referee = signUp(['referral_code' => $this->code->code]);

    $referral = Referral::sole();
    expect($referral->status)->toBe(ReferralStatus::Rejected)->and($referral->note)->toContain('appareil du parrain');
    payInvoice($referee, $this->creative);
    expect(RewardGrant::count())->toBe(0);
});

it('holds rewards above the threshold until the team validates them', function () {
    referralSetting(['review_above' => 3000]);
    RewardRule::factory()->create(['amount' => 5000]);
    $referee = signUp(['referral_code' => $this->code->code]);
    payInvoice($referee, $this->creative);

    $this->travel(8)->days();
    $this->artisan('referrals:release');
    $grant = RewardGrant::sole();
    expect($grant->needs_review)->toBeTrue()->and(CreditLedgerEntry::balanceOf($this->referrer))->toBe(0);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $this->actingAs($admin, 'staff');
    livewire(ManageRewardGrants::class)->callTableAction('approve', $grant)->assertHasNoTableActionErrors();

    expect($grant->fresh())->status->toBe(RewardGrantStatus::Acquired)->reviewed_by->toBe($admin->id)
        ->and(CreditLedgerEntry::balanceOf($this->referrer))->toBe(5000);
});

it('flags a referee signing up from the same address as another, and caps rewards per day', function () {
    referralSetting(['daily_cap' => 1]);
    RewardRule::factory()->create();
    $first = signUp(['referral_code' => $this->code->code], '10.0.0.1');
    $second = signUp(['referral_code' => $this->code->code, 'email' => 'second@example.ci']);

    payInvoice($first, $this->creative);
    payInvoice($second, $this->creative);

    $grants = RewardGrant::orderBy('id')->get();
    expect($grants[0]->needs_review)->toBeFalse()
        ->and($grants[1]->needs_review)->toBeTrue()
        ->and($grants[1]->review_reason)->toBe('Plafond quotidien atteint.');

    referralSetting(['daily_cap' => null]);
    $third = signUp(['referral_code' => $this->code->code, 'email' => 'third@example.ci'], '10.0.0.1');
    payInvoice($third, $this->creative);
    expect(RewardGrant::latest('id')->first()->review_reason)->toBe('Même adresse de connexion qu’un autre filleul.');
});

it('applies tiers, entities and minimum amounts', function () {
    $academy = Entity::where('slug', 'academy')->firstOrFail();
    RewardRule::factory()->create(['name' => 'Au 2e', 'nth_referral' => 2, 'amount' => 10000]);
    RewardRule::factory()->create(['name' => 'Academy', 'entity_id' => $academy->id, 'amount' => 2000]);
    RewardRule::factory()->create(['name' => 'Gros paiement', 'min_invoice_amount' => 200000, 'amount' => 3000]);

    payInvoice(signUp(['referral_code' => $this->code->code]), $this->creative);
    expect(RewardGrant::count())->toBe(0);

    payInvoice(signUp(['referral_code' => $this->code->code, 'email' => 'b@example.ci']), $academy);
    expect(RewardGrant::with('rule')->get()->pluck('rule.name')->sort()->values()->all())->toBe(['Academy', 'Au 2e']);
});

it('cancels a reward whose payment no longer stands, and expires unspent credit', function () {
    RewardRule::factory()->create(['amount' => 4000, 'validity_days' => 30]);
    $invoice = payInvoice(signUp(['referral_code' => $this->code->code]), $this->creative);
    $invoice->forceFill(['status' => InvoiceStatus::Cancelled])->save();
    $this->travel(8)->days();
    $this->artisan('referrals:release');
    expect(RewardGrant::sole()->status)->toBe(RewardGrantStatus::Cancelled)->and(CreditLedgerEntry::count())->toBe(0);

    payInvoice(signUp(['referral_code' => $this->code->code, 'email' => 'b@example.ci']), $this->creative);
    $this->travel(8)->days();
    $this->artisan('referrals:release');
    expect(CreditLedgerEntry::balanceOf($this->referrer))->toBe(4000);

    $this->travel(31)->days();
    $this->artisan('referrals:release');
    expect(RewardGrant::latest('id')->first())->status->toBe(RewardGrantStatus::Expired)->remaining->toBe(0)
        ->and(CreditLedgerEntry::balanceOf($this->referrer))->toBe(0)
        ->and(CreditLedgerEntry::latest('id')->first()->reason)->toBe(CreditReason::Expiry);
});

it('grants nothing while the programme is closed', function () {
    referralSetting(['enabled' => false]);
    RewardRule::factory()->create();
    payInvoice(signUp(['referral_code' => $this->code->code]), $this->creative);

    expect(RewardGrant::count())->toBe(0);
    $this->actingAs($this->referrer, 'web')->get(route('client.referrals'))->assertOk()->assertSee('fermé');
});

it('keeps the credit ledger append-only', function () {
    $entry = app(RecordCredit::class)($this->referrer, 1000, CreditReason::Adjustment);

    expect(fn () => $entry->update(['amount' => 99999]))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(fn () => app(RecordCredit::class)($this->referrer, -2000, CreditReason::Adjustment))->toThrow(DomainException::class);
});

it('keeps referral screens to the right people', function () {
    $this->get(route('client.referrals'))->assertRedirect();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff');
    $this->get(ManageRewardRules::getUrl())->assertForbidden();
    $this->get(ManageRewardGrants::getUrl())->assertForbidden();
    $this->get(ListReferrals::getUrl())->assertForbidden();

    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');
    livewire(ManageRewardRules::class)
        ->callAction('create', data: ['name' => 'Crédit parrain', 'beneficiary' => 'referrer', 'kind' => 'credit', 'amount' => 5000, 'is_active' => true])
        ->assertHasNoActionErrors();
    expect(RewardRule::where('name', 'Crédit parrain')->value('amount'))->toBe(5000);
    livewire(ListReferrals::class)->assertOk();
});

<?php

use App\Enums\Audience;
use App\Enums\CouponType;
use App\Enums\FieldType;
use App\Enums\InvoiceStatus;
use App\Enums\PartnerStatus;
use App\Enums\QuoteStatus;
use App\Enums\ReferralStatus;
use App\Enums\RequestType;
use App\Events\InvoicePaid;
use App\Filament\Resources\PartnerProfiles\Pages\ManagePartnerProfiles;
use App\Models\Coupon;
use App\Models\Entity;
use App\Models\Form;
use App\Models\Invoice;
use App\Models\PartnerMaterial;
use App\Models\PartnerProfile;
use App\Models\PartnerTier;
use App\Models\Quote;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardGrant;
use App\Models\RewardRule;
use App\Models\User;
use App\Notifications\PartnerApproved;
use App\Notifications\PartnerRequested;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->user = User::factory()->create(['name' => 'Fatou Diallo']);
    $this->bronze = PartnerTier::factory()->create(['name' => 'Bronze', 'min_referrals' => 1, 'perks' => 'Commission de bienvenue']);
    $this->silver = PartnerTier::factory()->create(['name' => 'Argent', 'min_referrals' => 3]);
});

function admin(): User
{
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    return $admin;
}

/** A referee of $partner whose first invoice is paid (a validated referral). */
function paidReferee(User $partner): Invoice
{
    $referral = Referral::factory()->create(['referral_code_id' => ReferralCode::forUser($partner)->id]);
    $invoice = Invoice::factory()->create(['user_id' => $referral->referee_id, 'entity_id' => test()->creative->id, 'amount' => 100000, 'status' => InvoiceStatus::Paid, 'paid_at' => now()]);
    InvoicePaid::dispatch($invoice);

    return $invoice;
}

it('takes a partnership request, then the administrator opens the partner space with a dedicated code', function () {
    $this->actingAs($this->user)->get(route('client.partner'))->assertOk()->assertSee('Envoyer ma demande');
    $this->post(route('client.partner.apply'), ['organization' => 'École Horizon', 'kind' => 'school', 'website' => 'https://horizon.example.ci'])
        ->assertRedirect(route('client.partner'));

    $profile = PartnerProfile::sole();
    expect($profile->status)->toBe(PartnerStatus::Pending);
    Notification::assertSentTo(User::where('email', 'admin@ilmaan.test')->first(), PartnerRequested::class);
    $this->get(route('client.partner'))->assertSee('en cours d’examen');

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(admin(), 'staff');
    livewire(ManagePartnerProfiles::class)
        ->callTableAction('approve', $profile, data: ['code' => 'horizon'])->assertHasNoTableActionErrors();

    expect($profile->fresh()->status)->toBe(PartnerStatus::Active)
        ->and($this->user->fresh()->hasRole('partner'))->toBeTrue()
        ->and(ReferralCode::where('user_id', $this->user->id)->value('code'))->toBe('HORIZON');
    Notification::assertSentTo($this->user, PartnerApproved::class);

    livewire(ManagePartnerProfiles::class)->callTableAction('suspend', $profile);
    expect($profile->fresh()->status)->toBe(PartnerStatus::Suspended)->and($this->user->fresh()->hasRole('partner'))->toBeFalse();
});

it('refuses a code already taken by someone else', function () {
    $profile = PartnerProfile::factory()->create(['user_id' => $this->user->id]);
    ReferralCode::factory()->create(['code' => 'HORIZON']);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(admin(), 'staff');
    livewire(ManagePartnerProfiles::class)->callTableAction('approve', $profile, data: ['code' => 'HORIZON']);

    expect($profile->fresh()->status)->toBe(PartnerStatus::Pending);
});

it('opens a pending profile from the partnership form for a signed-in account', function () {
    $form = Form::query()->create(['entity_id' => $this->creative->id, 'name' => 'Partenariat', 'slug' => 'partenariat', 'request_type' => RequestType::Partnership, 'is_active' => true]);
    $form->fields()->create(['type' => FieldType::Textarea->value, 'name' => 'projet', 'label' => 'Votre projet', 'is_required' => true, 'sort_order' => 1]);

    $this->actingAs($this->user)->post('/creative/formulaires/partenariat', ['fields' => ['projet' => 'Nous formons 200 jeunes.']])->assertSessionHasNoErrors();

    expect(PartnerProfile::sole())->user_id->toBe($this->user->id)->status->toBe(PartnerStatus::Pending)->form_submission_id->not->toBeNull();
});

it('shows the partner dashboard with tier progress, results and materials', function () {
    PartnerProfile::factory()->active()->create(['user_id' => $this->user->id]);
    PartnerMaterial::factory()->create(['title' => 'Affiche rentrée', 'caption' => 'Formez-vous avec ILMAAN']);
    paidReferee($this->user);
    paidReferee($this->user);

    $this->actingAs($this->user)->get(route('client.partner'))->assertOk()
        ->assertSee('Bronze')->assertSee('2 sur 3 parrainages validés pour atteindre Argent')
        ->assertSee('aria-valuenow="50"', false)
        ->assertSee('Affiche rentrée')->assertSee('Commission de bienvenue')->assertSee(ReferralCode::forUser($this->user)->link());
    $this->get(route('client.dashboard'))->assertSee('Espace partenaire');
});

it('pays partner rules by tier and keeps client rules for clients', function () {
    PartnerProfile::factory()->active()->create(['user_id' => $this->user->id]);
    RewardRule::factory()->create(['name' => 'Clients', 'audience' => Audience::Clients, 'amount' => 5000]);
    RewardRule::factory()->create(['name' => 'Bronze', 'audience' => Audience::Partners, 'partner_tier_id' => $this->bronze->id, 'amount' => 2000]);
    RewardRule::factory()->create(['name' => 'Argent', 'audience' => Audience::Partners, 'partner_tier_id' => $this->silver->id, 'amount' => 7000]);

    paidReferee($this->user);
    paidReferee($this->user);
    paidReferee($this->user);
    expect(RewardGrant::with('rule')->orderBy('id')->get()->pluck('rule.name')->all())->toBe(['Bronze', 'Bronze', 'Argent']);

    $client = User::factory()->create();
    paidReferee($client);
    expect(RewardGrant::where('user_id', $client->id)->sole()->amount)->toBe(5000)
        ->and(Referral::where('referrer_id', $client->id)->sole()->status)->toBe(ReferralStatus::Qualified);
});

it('keeps partner promo codes for partners who reached the tier', function () {
    $coupon = Coupon::factory()->create(['code' => 'PARTENAIRE', 'type' => CouponType::Percent, 'value' => 10, 'audience' => Audience::Partners, 'partner_tier_id' => $this->silver->id]);
    $quote = Quote::factory()->create(['user_id' => $this->user->id, 'entity_id' => $this->creative->id, 'status' => QuoteStatus::Sent]);

    $this->actingAs($this->user)->post(route('client.quotes.coupon', $quote), ['code' => 'PARTENAIRE'])
        ->assertSessionHasErrors(['code' => 'Ce code est réservé à un autre public.']);

    PartnerProfile::factory()->active()->create(['user_id' => $this->user->id]);
    foreach (range(1, 3) as $ignored) {
        paidReferee($this->user);
    }
    $this->post(route('client.quotes.coupon', $quote), ['code' => 'PARTENAIRE'])->assertSessionHasNoErrors();
    expect($quote->fresh()->coupon_id)->toBe($coupon->id);
});

it('keeps partner screens to the right people', function () {
    $this->actingAs($this->user)->get(route('client.partner'))->assertOk()->assertDontSee('Supports à partager');

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff')->get(ManagePartnerProfiles::getUrl())->assertForbidden();
});

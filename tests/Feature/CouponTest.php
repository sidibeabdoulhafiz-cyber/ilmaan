<?php

use App\Enums\CouponType;
use App\Enums\QuoteStatus;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\Quote;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->client = User::factory()->create();
    $this->quote = Quote::factory()->sent()->withLine(200000)->create(['entity_id' => $this->creative->id, 'user_id' => $this->client->id]);
});

it('takes a promo code off the quote, then records its use when the client accepts', function () {
    Coupon::factory()->create(['code' => 'BIENVENUE10', 'value' => 10]);

    $this->actingAs($this->client)->post(route('client.quotes.coupon', $this->quote), ['code' => ' bienvenue10 '])
        ->assertRedirect(route('client.quotes.show', $this->quote));

    expect($this->quote->fresh())->total->toBe(180000)->discount->toBe(20000);
    $this->get(route('client.quotes.show', $this->quote))->assertSee('BIENVENUE10')->assertSee('Sous-total');

    $this->post(route('client.quotes.accept', $this->quote))->assertRedirect();
    $redemption = CouponRedemption::sole();
    expect($redemption->discount)->toBe(20000)
        ->and($this->quote->invoices()->sole()->amount)->toBe(90000); // 50 % deposit on the discounted total
});

it('refuses a code that does not fit, with the reason', function (array $coupon, string $message) {
    Coupon::factory()->create(['code' => 'TEST', ...$coupon]);

    $this->actingAs($this->client)->from(route('client.quotes.show', $this->quote))
        ->post(route('client.quotes.coupon', $this->quote), ['code' => 'TEST'])
        ->assertSessionHasErrors(['code' => $message]);
    expect($this->quote->fresh())->total->toBe(200000)->coupon_id->toBeNull();
})->with([
    'expired' => [['ends_at' => now()->subDay()], 'Ce code n’est pas valable en ce moment.'],
    'inactive' => [['is_active' => false], 'Ce code n’est pas valable en ce moment.'],
    'other entity' => [['entity_id' => fn () => Entity::where('slug', 'academy')->value('id')], 'Ce code ne s’applique pas à cette prestation.'],
    'minimum' => [['min_amount' => 300000], fn () => 'Ce code demande un devis d’au moins '.Money::fcfa(300000).'.'],
]);

it('refuses an unknown code, a pack outside the scope, a second order and a second use', function () {
    $this->actingAs($this->client)->post(route('client.quotes.coupon', $this->quote), ['code' => 'NOPE'])->assertSessionHasErrors(['code' => 'Ce code est inconnu.']);

    $pack = Pack::where('entity_id', $this->creative->id)->firstOrFail();
    Coupon::factory()->create(['code' => 'PACK'])->packs()->attach($pack);
    $this->post(route('client.quotes.coupon', $this->quote), ['code' => 'PACK'])->assertSessionHasErrors(['code' => 'Ce code ne s’applique pas à ce pack.']);

    Quote::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id, 'status' => QuoteStatus::Accepted]);
    Coupon::factory()->create(['code' => 'PREMIERE', 'first_order_only' => true]);
    $this->post(route('client.quotes.coupon', $this->quote), ['code' => 'PREMIERE'])->assertSessionHasErrors(['code' => 'Ce code est réservé à une première commande.']);

    $once = Coupon::factory()->create(['code' => 'UNEFOIS']);
    $other = Quote::factory()->sent()->withLine()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]);
    CouponRedemption::create(['coupon_id' => $once->id, 'user_id' => $this->client->id, 'quote_id' => $other->id, 'discount' => 1000]);
    $this->post(route('client.quotes.coupon', $this->quote), ['code' => 'UNEFOIS'])->assertSessionHasErrors(['code' => 'Vous avez déjà utilisé ce code.']);
});

it('adds the code of a ?promo= link to the client’s quote', function () {
    Coupon::factory()->create(['code' => 'ETE', 'type' => CouponType::Fixed, 'value' => 15000]);

    $this->get('/creative?promo=ete')->assertOk();
    $this->actingAs($this->client)->get(route('client.quotes.show', $this->quote))->assertSee('Code ETE appliqué.');

    expect($this->quote->fresh()->total)->toBe(185000);
});

it('shows an offered service as a free line without changing the total', function () {
    Coupon::factory()->create(['code' => 'CADEAU', 'type' => CouponType::FreeService, 'value' => 0, 'free_service' => 'Une déclinaison réseaux sociaux']);

    $this->actingAs($this->client)->post(route('client.quotes.coupon', $this->quote), ['code' => 'CADEAU']);

    expect($this->quote->fresh()->total)->toBe(200000);
    $this->get(route('client.quotes.show', $this->quote))->assertSee('Offert : Une déclinaison réseaux sociaux');
});

it('takes off a code whose limit was reached before the client accepted', function () {
    $coupon = Coupon::factory()->create(['code' => 'DERNIER', 'max_uses' => 1]);
    $this->actingAs($this->client)->post(route('client.quotes.coupon', $this->quote), ['code' => 'DERNIER']);

    $someoneElse = Quote::factory()->sent()->withLine()->create(['entity_id' => $this->creative->id]);
    CouponRedemption::create(['coupon_id' => $coupon->id, 'user_id' => $someoneElse->user_id, 'quote_id' => $someoneElse->id, 'discount' => 1]);

    $this->post(route('client.quotes.accept', $this->quote))->assertSessionHasErrors('code');
    expect($this->quote->fresh())->status->toBe(QuoteStatus::Sent)->coupon_id->toBeNull()->total->toBe(200000);
});

it('lets the team create codes, scoped to the entities they manage', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $academyCode = Coupon::factory()->create(['code' => 'ACADEMY', 'entity_id' => Entity::where('slug', 'academy')->value('id')]);
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');

    livewire(ManageCoupons::class)
        ->callAction('create', data: ['code' => 'rentree-27', 'type' => 'percent', 'value' => 15, 'max_uses_per_client' => 1, 'is_active' => true])
        ->assertHasNoActionErrors();
    expect(Coupon::where('code', 'RENTREE-27')->exists())->toBeTrue();

    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ManageCoupons::class)->assertCanNotSeeTableRecords([$academyCode]);
});

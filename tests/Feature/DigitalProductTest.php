<?php

use App\Enums\LicenseStatus;
use App\Filament\Resources\DigitalProducts\Pages\EditDigitalProduct;
use App\Filament\Resources\DigitalProducts\RelationManagers\LicensesRelationManager;
use App\Models\DigitalProduct;
use App\Models\Entity;
use App\Models\Payment;
use App\Models\ProductLicense;
use App\Models\User;
use App\Notifications\ProductReady;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    Storage::fake('local');
    Storage::disk('local')->put('products/job-starter.pdf', '%PDF-1.4 guide');
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
    $this->product = DigitalProduct::factory()->create([
        'entity_id' => $this->academy->id, 'title' => 'Job Starter', 'slug' => 'job-starter', 'price' => 15000,
        'file_path' => 'products/job-starter.pdf', 'access_url' => 'https://outils.example.test/job-starter', 'max_downloads' => 2,
    ]);
    $this->client = User::factory()->create();
});

it('sells a product, then delivers it only after the verified payment, through a short-lived link', function () {
    $this->get('/academy')->assertSee('Job Starter');
    $this->get('/academy/produits/job-starter')->assertOk()->assertSee('"@type":"Product"', false)->assertSee(route('client.products.buy', $this->product), false);

    $this->actingAs($this->client)->post(route('client.products.buy.store', $this->product));
    $license = ProductLicense::sole();
    expect($license->status)->toBe(LicenseStatus::Pending)->and($license->invoice->amount)->toBe(15000);
    $this->get(route('client.products'))->assertDontSee('outils.example.test');
    $this->get(route('client.products.download', $license))->assertForbidden();

    $this->post(route('client.invoices.pay', $license->invoice));
    $this->post(route('fake-checkout.complete', Payment::sole()->provider_session_id), ['outcome' => 'success']);
    expect($license->fresh()->status)->toBe(LicenseStatus::Active);
    Notification::assertSentTo($this->client, ProductReady::class, fn (ProductReady $n): bool => $n->license->is($license));
    $this->get(route('client.products'))->assertSee('outils.example.test')->assertSee($license->code);

    // The button hands out a signed link; the file itself refuses an unsigned or expired address.
    $signed = $this->get(route('client.products.download', $license))->assertRedirect()->headers->get('Location');
    $this->get(route('client.products.file', $license))->assertForbidden();
    $this->get($signed)->assertOk()->assertDownload('job-starter.pdf');
    $this->travel(11)->minutes();
    $this->get($signed)->assertForbidden();

    // Download limit per licence.
    $this->get($this->get(route('client.products.download', $license))->headers->get('Location'))->assertOk();
    $this->get(route('client.products.download', $license))->assertSessionHasErrors('download');
    expect($license->fresh()->download_count)->toBe(2);

    // Buying again returns the same licence, no second invoice.
    $this->post(route('client.products.buy.store', $this->product))->assertRedirect(route('client.products'));
    expect(ProductLicense::count())->toBe(1);
});

it('never hands a product to someone else', function () {
    $license = ProductLicense::factory()->create(['digital_product_id' => $this->product->id, 'user_id' => $this->client->id]);
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('client.products'))->assertDontSee('Job Starter');
    $this->get(route('client.products.download', $license))->assertForbidden();

    $license->update(['status' => LicenseStatus::Revoked]);
    $this->actingAs($this->client)->get(route('client.products.download', $license))->assertForbidden();
});

it('lets the team create access codes that each give the product once', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('email', 'academy@ilmaan.test')->firstOrFail(), 'staff');
    livewire(LicensesRelationManager::class, ['ownerRecord' => $this->product, 'pageClass' => EditDigitalProduct::class])
        ->callTableAction('codes', data: ['count' => 2, 'note' => 'Partenaire'])->assertHasNoTableActionErrors();
    [$first, $second] = ProductLicense::query()->orderBy('id')->pluck('code')->all();
    expect($first)->toMatch('/^ILM-[A-Z2-9]{4}-[A-Z2-9]{4}$/');

    $this->actingAs($this->client, 'web')->post(route('client.products.redeem'), ['code' => strtolower(str_replace('-', ' ', $first))])
        ->assertRedirect(route('client.products'));
    expect(ProductLicense::where('code', $first)->first())->user_id->toBe($this->client->id)->status->toBe(LicenseStatus::Active);

    $this->post(route('client.products.redeem'), ['code' => $second])->assertSessionHasErrors(['code' => 'Vous avez déjà ce produit : gardez ce code pour quelqu’un d’autre.']);
    $this->actingAs(User::factory()->create(), 'web')->post(route('client.products.redeem'), ['code' => $first])->assertSessionHasErrors(['code' => 'Ce code a déjà été utilisé.']);
    $this->post(route('client.products.redeem'), ['code' => 'ILM-AAAA-BBBB'])->assertSessionHasErrors(['code' => 'Ce code n’est pas valable.']);
});

it('keeps products and their codes inside the staff member’s entities', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditDigitalProduct::class, ['record' => $this->product->id])->assertNotFound(); // outside their list
});

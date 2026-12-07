<?php

use App\Actions\Billing\AcceptQuote;
use App\Actions\Billing\SendQuote;
use App\Enums\BookingStatus;
use App\Enums\EntityStatus;
use App\Enums\InvoiceKind;
use App\Events\InvoicePaid;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Spaces\Pages\CreateSpace;
use App\Filament\Resources\Spaces\Pages\EditSpace;
use App\Filament\Resources\Spaces\RelationManagers\ImagesRelationManager;
use App\Models\Booking;
use App\Models\Entity;
use App\Models\Space;
use App\Models\SpaceClosure;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use App\Notifications\BookingDeclined;
use App\Notifications\BookingRequested;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->sawa = Entity::where('slug', 'sawa')->firstOrFail();
    $this->sawa->update(['status' => EntityStatus::Active]);
    $this->client = User::factory()->create();
    $this->client->markEmailAsVerified();
});

function sawaStaff(string $role = 'sawa-manager'): User
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::factory()->create();
    $user->assignRole($role);
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

it('shows the spaces with their photos and taken dates once Sawa is open', function () {
    $hall = Space::factory()->create(['name' => 'Grande salle', 'slug' => 'grande-salle', 'summary' => 'Pour vos mariages.']);
    Space::factory()->create(['name' => 'Salle cachée', 'is_published' => false]);
    $hall->images()->create(['path' => 'spaces/x/a', 'width' => 1200, 'height' => 800, 'sizes' => [480, 1200], 'placeholder' => 'data:,', 'alt' => 'Salle dressée pour 150 invités', 'sort_order' => 1]);
    $hall->images()->create(['path' => 'spaces/x/b', 'width' => 1200, 'height' => 800, 'sizes' => [480, 1200], 'placeholder' => 'data:,', 'alt' => null, 'sort_order' => 2]);
    Booking::factory()->confirmed()->create(['space_id' => $hall->id, 'starts_at' => now()->addDays(5)->startOfDay(), 'ends_at' => now()->addDays(7)->startOfDay()]);
    Booking::factory()->create(['space_id' => $hall->id, 'starts_at' => now()->addDays(20)->startOfDay(), 'ends_at' => now()->addDays(21)->startOfDay()]);

    $this->get('/sawa')->assertOk()->assertSee('Grande salle')->assertSee('id="espaces"', false)->assertDontSee('Salle cachée');
    $page = $this->get($hall->publicUrl())->assertOk()
        ->assertSee('"@type":"Place"', false)->assertSee('Salle dressée pour 150 invités')->assertDontSee('spaces/x/b')
        ->assertSee('data-lightbox', false)->assertSee('Disponibilités')
        ->assertSee('Du '.now()->addDays(5)->locale('fr')->translatedFormat('j F'));
    expect(substr_count($page->getContent(), 'data-open='))->toBe(1);

    $this->sawa->update(['status' => EntityStatus::ComingSoon]);
    $this->get($hall->publicUrl())->assertNotFound();
    $this->actingAs($this->client)->get(route('client.bookings.create', $hall))->assertNotFound();
});

it('takes a request for free dates, alerts the team, and refuses taken or closed ones', function () {
    $field = Space::factory()->hourly()->create();
    $manager = User::factory()->create();
    $manager->assignRole('sawa-manager');
    $day = now()->addDays(3)->toDateString();
    $this->actingAs($this->client);

    $this->post(route('client.bookings.store', $field), ['start_date' => $day, 'start_time' => '18:00', 'end_time' => '20:30', 'guests' => 14, 'event_type' => 'Match'])
        ->assertRedirect(route('client.bookings'));
    $booking = Booking::sole();
    expect($booking)->status->toBe(BookingStatus::Requested)->entity_id->toBe($this->sawa->id)
        ->and($booking->starts_at->format('Y-m-d H:i'))->toBe($day.' 18:00')->and($booking->units())->toBe(3);
    Notification::assertSentTo($manager, BookingRequested::class);
    Notification::assertNotSentTo(User::where('email', 'creative@ilmaan.test')->first(), BookingRequested::class);

    $booking->update(['status' => BookingStatus::Confirmed]);
    $this->post(route('client.bookings.store', $field), ['start_date' => $day, 'start_time' => '19:00', 'end_time' => '21:00'])->assertSessionHasErrors('start_date');
    $this->post(route('client.bookings.store', $field), ['start_date' => $day, 'start_time' => '20:30', 'end_time' => '21:30'])->assertSessionHasNoErrors();
    SpaceClosure::create(['space_id' => $field->id, 'starts_at' => now()->addDays(4)->startOfDay(), 'ends_at' => now()->addDays(5)->startOfDay()]);
    $this->post(route('client.bookings.store', $field), ['start_date' => now()->addDays(4)->toDateString(), 'start_time' => '10:00', 'end_time' => '11:00'])->assertSessionHasErrors('start_date');
    $this->post(route('client.bookings.store', $field), ['start_date' => $day, 'start_time' => '10:00', 'end_time' => '09:00'])->assertSessionHasErrors('end_time');
    $this->post(route('client.bookings.store', $field), ['start_date' => now()->subDay()->toDateString(), 'start_time' => '10:00', 'end_time' => '11:00'])->assertSessionHasErrors('start_date');
    $this->post(route('client.bookings.store', $field), ['start_date' => $day, 'start_time' => '22:00', 'end_time' => '23:00', 'guests' => 40])->assertSessionHasErrors('guests');
});

it('turns a request into a quote, and the paid deposit confirms the booking and takes the dates', function () {
    $room = Space::factory()->nightly()->create(['deposit_percent' => 30]);
    $arrival = now()->addDays(10)->toDateString();
    $this->actingAs($this->client)->post(route('client.bookings.store', $room), ['start_date' => $arrival, 'end_date' => now()->addDays(12)->toDateString(), 'guests' => 2]);
    $booking = Booking::sole();
    expect($booking->units())->toBe(2);

    sawaStaff();
    livewire(ListBookings::class)->assertCanSeeTableRecords([$booking])->callTableAction('quote', $booking);
    $quote = $booking->fresh()->quote;
    expect($quote)->total->toBe(60000)->deposit_percent->toBe(30)->user_id->toBe($this->client->id)
        ->and($quote->lines()->sole()->quantity)->toBe(2)->and($booking->fresh()->status)->toBe(BookingStatus::Quoted);

    app(SendQuote::class)($quote);
    $invoice = app(AcceptQuote::class)($quote->fresh());
    expect($invoice)->kind->toBe(InvoiceKind::Deposit)->amount->toBe(18000);
    $this->actingAs($this->client)->get(route('client.bookings'))->assertSee('Payer l’acompte');

    InvoicePaid::dispatch($invoice);
    expect($booking->fresh())->status->toBe(BookingStatus::Confirmed)->confirmed_at->not->toBeNull()
        ->and($room->isFree(now()->addDays(11)->startOfDay(), now()->addDays(11)->endOfDay()))->toBeFalse();
    Notification::assertSentTo($this->client, BookingConfirmed::class);
});

it('lets the team decline with a reason and the client withdraw an open request', function () {
    $hall = Space::factory()->create();
    $declined = Booking::factory()->create(['space_id' => $hall->id, 'user_id' => $this->client->id]);
    $open = Booking::factory()->create(['space_id' => $hall->id, 'user_id' => $this->client->id, 'starts_at' => now()->addDays(30)->startOfDay(), 'ends_at' => now()->addDays(31)->startOfDay()]);

    sawaStaff();
    livewire(ListBookings::class)->callTableAction('decline', $declined, ['reason' => 'Salle en travaux.']);
    expect($declined->fresh())->status->toBe(BookingStatus::Declined)->decline_reason->toBe('Salle en travaux.');
    Notification::assertSentTo($this->client, BookingDeclined::class);

    $this->actingAs(tap(User::factory()->create())->markEmailAsVerified(), 'web')->post(route('client.bookings.cancel', $open))->assertForbidden();
    $this->actingAs($this->client, 'web')->post(route('client.bookings.cancel', $open))->assertRedirect();
    expect($open->fresh()->status)->toBe(BookingStatus::Cancelled);
    $this->post(route('client.bookings.cancel', $declined))->assertForbidden();
});

it('keeps Sawa bookings away from other branches’ staff', function () {
    $booking = Booking::factory()->create();
    $creative = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $creative->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs($creative, 'staff')->get(ListBookings::getUrl())->assertForbidden();
    sawaStaff();
    livewire(ListBookings::class)->assertCanSeeTableRecords([$booking]);
});

it('lets the manager create a space with a cover photo and add a gallery', function () {
    Storage::fake('portfolio');
    sawaStaff();

    livewire(CreateSpace::class)->fillForm([
        'entity_id' => $this->sawa->id, 'kind' => 'venue', 'name' => 'Jardin', 'slug' => 'jardin', 'price_unit' => 'event', 'deposit_percent' => 40,
        'cover_upload' => UploadedFile::fake()->image('jardin.jpg', 2400, 1600), 'cover_alt' => 'Jardin éclairé le soir', 'is_published' => true,
    ])->call('create')->assertHasNoFormErrors();
    $space = Space::sole();
    expect($space)->cover_sizes->toBe([480, 1200, 2000])->is_published->toBeTrue();

    livewire(ImagesRelationManager::class, ['ownerRecord' => $space, 'pageClass' => EditSpace::class])
        ->callTableAction('upload', data: ['photos' => [UploadedFile::fake()->image('a.jpg', 1600, 1000), UploadedFile::fake()->image('b.jpg', 1600, 1000)]])
        ->assertHasNoTableActionErrors();
    expect($space->images()->count())->toBe(2);
    Storage::disk('portfolio')->assertExists($space->images()->first()->path.'-1200.webp');

    livewire(CreateSpace::class)->fillForm(['entity_id' => Entity::where('slug', 'creative')->value('id'), 'kind' => 'venue', 'name' => 'X', 'slug' => 'x', 'price_unit' => 'day', 'deposit_percent' => 50])
        ->call('create');
    expect(Space::count())->toBe(1);
});

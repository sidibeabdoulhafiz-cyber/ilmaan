<?php

use App\Contracts\PushSender;
use App\Enums\CampaignStatus;
use App\Events\InvoicePaid;
use App\Filament\Resources\PushMessages\Pages\CreatePushMessage;
use App\Filament\Resources\PushMessages\Pages\ListPushMessages;
use App\Jobs\SendPushMessage;
use App\Models\Consent;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\UserActivity;
use App\Notifications\Channels\PushChannel;
use App\Notifications\ProjectMessage;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;

use function Pest\Livewire\livewire;

/** A sender that records what it would send; endpoints containing "gone" are reported as no longer accepted. */
class RecordingPushSender implements PushSender
{
    /** @var array<int, array{ids: array<int, int>, payload: array<string, string>}> */
    public array $sent = [];

    public function send(Collection $subscriptions, array $payload): array
    {
        $this->sent[] = ['ids' => $subscriptions->pluck('id')->all(), 'payload' => $payload];
        $expired = $subscriptions->filter(fn (PushSubscription $s): bool => str_contains($s->endpoint, 'gone'))->pluck('id')->values()->all();

        return ['sent' => $subscriptions->count() - count($expired), 'failed' => 0, 'expired' => $expired];
    }

    public function publicKey(): ?string
    {
        return 'BPublicKeyForTests';
    }
}

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->sender = new RecordingPushSender;
    app()->instance(PushSender::class, $this->sender);
    $this->client = User::factory()->create();
    $this->client->markEmailAsVerified();
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function subscribe(User $user, string $endpoint, array $topics): PushSubscription
{
    return PushSubscription::create([
        'user_id' => $user->id, 'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'BKey', 'auth_token' => 'auth', 'topics' => $topics,
    ]);
}

it('subscribes a device with its topics, logs the consent and unsubscribes in one gesture', function () {
    $payload = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BNcRdreALRFX', 'auth' => 'tBHItJI5'], 'contentEncoding' => 'aes128gcm', 'topics' => ['academy', 'projects']];

    $this->actingAs($this->client)->postJson(route('client.push.store'), $payload)->assertCreated();
    $this->postJson(route('client.push.store'), [...$payload, 'topics' => ['hacked']])->assertUnprocessable();
    $this->postJson(route('client.push.store'), [...$payload, 'endpoint' => 'http://fcm.googleapis.com/fcm/send/abc'])->assertUnprocessable();
    // Only the browsers' push services: the server never calls another host (SSRF).
    foreach (['https://169.254.169.254/latest', 'https://evil.example/fcm.googleapis.com', 'https://fcm.googleapis.com.evil.example/x', 'https://user@fcm.googleapis.com/x', 'https://fcm.googleapis.com:8443/x'] as $endpoint) {
        $this->postJson(route('client.push.store'), [...$payload, 'endpoint' => $endpoint])->assertUnprocessable();
    }
    expect(PushSubscription::sole())->user_id->toBe($this->client->id)->topics->toBe(['academy', 'projects'])
        ->and(Consent::where('user_id', $this->client->id)->where('channel', 'push')->sole()->granted)->toBeTrue();

    // Someone else cannot remove it.
    $this->actingAs(User::factory()->create())->deleteJson(route('client.push.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
    expect(PushSubscription::count())->toBe(1);

    $this->actingAs($this->client)->deleteJson(route('client.push.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
    expect(PushSubscription::count())->toBe(0)
        ->and(Consent::where('user_id', $this->client->id)->where('channel', 'push')->latest('id')->first()->granted)->toBeFalse();
});

it('sends a scheduled notification to its topic in batches, most active first, and drops expired devices', function () {
    config(['services.webpush.batch_size' => 1]);
    $fan = User::factory()->create();
    $quiet = subscribe($this->client, 'https://fcm.googleapis.com/fcm/send/quiet', ['academy']);
    $active = subscribe($fan, 'https://fcm.googleapis.com/fcm/send/fan', ['academy', 'creative']);
    $gone = subscribe(User::factory()->create(), 'https://fcm.googleapis.com/fcm/send/gone', ['academy']);
    $other = subscribe(User::factory()->create(), 'https://fcm.googleapis.com/fcm/send/other', ['creative']);
    UserActivity::record($fan->id, $this->creative->id);

    $message = PushMessage::factory()->create(['entity_id' => $this->creative->id, 'status' => CampaignStatus::Scheduled, 'scheduled_at' => now()]);
    $this->artisan('push:send')->assertSuccessful();

    expect(collect($this->sender->sent)->pluck('ids')->all())->toBe([[$active->id], [$quiet->id], [$gone->id]])
        ->and($this->sender->sent[0]['payload'])->toMatchArray(['title' => 'Nouvelle session', 'url' => 'https://ilmaan.test/academy'])
        ->and($message->fresh())->status->toBe(CampaignStatus::Sent)->sent_count->toBe(2)->expired_count->toBe(1)
        ->and(PushSubscription::find($gone->id))->toBeNull()
        ->and(PushSubscription::find($other->id))->not->toBeNull();
});

it('stops a cancelled notification and keeps drafts unsent', function () {
    subscribe($this->client, 'https://fcm.googleapis.com/fcm/send/a', ['offers']);
    $draft = PushMessage::factory()->create(['topic' => 'offers']);
    $cancelled = PushMessage::factory()->create(['topic' => 'offers', 'status' => CampaignStatus::Cancelled]);

    $this->artisan('push:send');
    (new SendPushMessage($cancelled->id))->handle($this->sender);

    expect($this->sender->sent)->toBe([])->and($draft->fresh()->status)->toBe(CampaignStatus::Draft);
});

it('counts page views and payments per entity for signed-in clients only', function () {
    $this->get('/creative')->assertOk();
    expect(UserActivity::count())->toBe(0);

    $this->actingAs($this->client)->get('/creative')->assertOk();
    $this->get('/creative')->assertOk();
    InvoicePaid::dispatch(Invoice::factory()->create(['user_id' => $this->client->id, 'entity_id' => $this->creative->id]));

    expect(UserActivity::where('user_id', $this->client->id)->where('entity_id', $this->creative->id)->sole())
        ->views->toBe(2)->actions->toBe(1);
});

it('sends project news to the devices of clients who chose "Mes projets"', function () {
    $notification = new ProjectMessage('delivered', 'Projet livré', ['Vos fichiers sont prêts.'], 'Voir', 'https://ilmaan.test/espace/projets/1');
    expect($notification->via($this->client))->toBe(['mail']);

    subscribe($this->client, 'https://fcm.googleapis.com/fcm/send/me', ['projects']);
    expect($notification->via($this->client))->toBe(['mail', PushChannel::class]);

    app(PushChannel::class)->send($this->client, $notification);
    expect($this->sender->sent[0]['payload'])->toMatchArray(['title' => 'Projet livré', 'body' => 'Vos fichiers sont prêts.']);
});

it('changes the topics of every device from the preferences, and stops them when none is left', function () {
    subscribe($this->client, 'https://fcm.googleapis.com/fcm/send/phone', ['academy']);
    subscribe($this->client, 'https://fcm.googleapis.com/fcm/send/laptop', ['academy']);

    $this->actingAs($this->client)->get(route('client.preferences'))->assertOk()->assertSee('Mes projets')->assertSee('2 appareils');
    $this->put(route('client.preferences.update'), ['push_topics_shown' => '1', 'push_topics' => ['sawa', 'offers']])->assertRedirect();
    expect(PushSubscription::pluck('topics')->all())->toBe([['sawa', 'offers'], ['sawa', 'offers']]);

    $this->put(route('client.preferences.update'), ['push_topics_shown' => '1'])->assertRedirect();
    expect(PushSubscription::count())->toBe(0);
});

it('offers notifications after a useful action, never on arrival', function () {
    $this->actingAs($this->client)->get(route('client.dashboard'))->assertOk()->assertDontSee('data-push-offer', false);
    $this->withSession(['push_offer' => true])->get(route('client.dashboard'))->assertOk()->assertSee('data-push-offer', false)
        ->assertSee('Sur iPhone, ajoutez d’abord le site', false);
});

it('serves the installable app: manifest, icons, offline page and service worker', function () {
    $this->get(route('pwa.manifest'))->assertOk()->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('display', 'standalone')->assertJsonPath('icons.1.sizes', '512x512');
    $icon = $this->get(route('pwa.icon', 192))->assertOk()->assertHeader('Content-Type', 'image/png')->getContent();
    expect(array_slice((array) getimagesizefromstring($icon), 0, 2))->toBe([192, 192]);
    $this->get(route('pwa.icon', 64))->assertNotFound();
    $this->get(route('pwa.offline'))->assertOk()->assertSee('Pas de connexion');
    expect(file_get_contents(public_path('sw.js')))->toContain("addEventListener('push'")->toContain('/hors-ligne');
    $this->get('/')->assertSee('rel="manifest"', false);
});

it('lets the administrator write and schedule a notification, and keeps others out', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(CreatePushMessage::class)->fillForm(['title' => 'Promo', 'body' => '-20 % ce week-end', 'topic' => 'offers'])
        ->call('create')->assertHasNoFormErrors();
    $message = PushMessage::sole();
    livewire(ListPushMessages::class)->callTableAction('schedule', $message);
    expect($message->fresh()->status)->toBe(CampaignStatus::Scheduled)->and($message->created_by)->toBe($admin->id);

    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff')->get(ListPushMessages::getUrl())->assertForbidden();
});

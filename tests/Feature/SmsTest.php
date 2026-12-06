<?php

use App\Contracts\SmsSender;
use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Models\AppSetting;
use App\Models\Consent;
use App\Models\Entity;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\ProjectMessage;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

/** Records the messages instead of sending them. */
class RecordingSmsSender implements SmsSender
{
    /** @var array<int, array{to: string, text: string, sender: string|null}> */
    public array $sent = [];

    public function send(string $to, string $text, ?string $senderName = null): void
    {
        $this->sent[] = ['to' => $to, 'text' => $text, 'sender' => $senderName];
    }
}

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->sms = new RecordingSmsSender;
    app()->instance(SmsSender::class, $this->sms);
    $this->client = User::factory()->create(['phone' => '+2250701020304']);
    $this->client->markEmailAsVerified();
});

function smsOption(bool $enabled, ?string $sender = 'ILMAAN'): void
{
    AppSetting::whereNull('entity_id')->where('key', 'sms')->firstOrFail()->update(['value' => ['enabled' => $enabled, 'sender_name' => $sender]]);
}

it('sends nothing by SMS while the option is off, even to a client who accepted', function () {
    $this->client->forceFill(['sms_consent' => true])->save();
    $notification = new ProjectMessage('delivered', 'Projet livré', ['Vos fichiers sont prêts.'], 'Voir', 'https://ilmaan.test/espace/projets/1');

    expect($notification->via($this->client))->toBe(['mail']);
    $this->actingAs($this->client)->get(route('client.preferences'))->assertDontSee('par SMS');
});

it('lets the client accept SMS once the option is on, and texts them project news', function () {
    smsOption(true);
    $this->actingAs($this->client)->get(route('client.preferences'))->assertSee('Recevoir aussi les nouvelles de mes projets par SMS');
    $this->put(route('client.preferences.update'), ['sms_consent' => '1'])->assertRedirect();
    expect($this->client->fresh()->sms_consent)->toBeTrue()
        ->and(Consent::where('user_id', $this->client->id)->where('channel', 'sms')->sole()->granted)->toBeTrue();

    $notification = new ProjectMessage('delivered', 'Projet livré', ['Vos fichiers sont prêts.'], 'Voir', 'https://ilmaan.test/espace/projets/1');
    expect($notification->via($this->client->fresh()))->toContain(SmsChannel::class);
    app(SmsChannel::class)->send($this->client->fresh(), $notification);
    expect($this->sms->sent)->toBe([['to' => '+2250701020304', 'text' => 'Projet livré : https://ilmaan.test/espace/projets/1', 'sender' => 'ILMAAN']]);
});

it('sends a test SMS from the settings when the option is on', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');
    $portal = Entity::where('is_portal', true)->firstOrFail();

    livewire(EditEntityContent::class, ['record' => $portal->getRouteKey()])
        ->callAction(TestAction::make('smsTest')->schemaComponent('sms-option', 'form'), ['phone' => '07 01 02 03 04']);
    expect($this->sms->sent)->toBe([]);

    smsOption(true);
    livewire(EditEntityContent::class, ['record' => $portal->getRouteKey()])
        ->callAction(TestAction::make('smsTest')->schemaComponent('sms-option', 'form'), ['phone' => '07 01 02 03 04']);
    expect($this->sms->sent[0])->to->toBe('+2250701020304')->and($this->sms->sent[0]['sender'])->toBe('ILMAAN');
});

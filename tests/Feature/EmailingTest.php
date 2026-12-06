<?php

use App\Actions\Emailing\CampaignAudienceQuery;
use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RecipientStatus;
use App\Filament\Resources\EmailCampaigns\Pages\CreateEmailCampaign;
use App\Filament\Resources\EmailCampaigns\Pages\ListEmailCampaigns;
use App\Mail\CampaignMail;
use App\Models\AppSetting;
use App\Models\Consent;
use App\Models\EmailCampaign;
use App\Models\EmailRecipient;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    $this->travelTo(now()->setTime(10, 0));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->amina = User::factory()->create(['name' => 'Amina Koné', 'email_consent' => true]);
    $this->yao = User::factory()->create(['name' => 'Yao Kouassi', 'email_consent' => true]);
    $this->silent = User::factory()->create(['email_consent' => false]);
});

function emailing(array $values): void
{
    $setting = AppSetting::whereNull('entity_id')->where('key', 'emailing')->firstOrFail();
    $setting->update(['value' => array_merge((array) $setting->value, $values)]);
}

it('sends a campaign only to consenting clients, personalised, with tracking and unsubscribe', function () {
    $campaign = EmailCampaign::factory()->create(['status' => CampaignStatus::Scheduled, 'scheduled_at' => now(), 'button_label' => 'Voir', 'button_url' => 'https://ilmaan.test/creative']);

    $this->artisan('emailing:send')->assertSuccessful();

    Mail::assertSent(CampaignMail::class, 2);
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->user->is($this->silent));
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->user->email === 'admin@ilmaan.test');
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Sent);

    $recipient = EmailRecipient::where('user_id', $this->amina->id)->sole();
    $mail = new CampaignMail($campaign, $this->amina, $recipient);
    $mail->assertHasSubject('Bonjour Amina, nos nouveautés');
    $mail->assertSeeInHtml(route('email.unsubscribe', $recipient->token), false);
    $mail->assertDontSeeInHtml('href="https://ilmaan.test/academy"', false); // links are tracked

    $this->get(route('email.open', $recipient->token))->assertOk()->assertHeader('Content-Type', 'image/gif');
    $click = URL::signedRoute('email.click', ['token' => $recipient->token, 'url' => 'https://ilmaan.test/academy']);
    $this->get($click)->assertRedirect('https://ilmaan.test/academy');
    $this->get(route('email.click', ['token' => $recipient->token, 'url' => 'https://evil.example']))->assertForbidden();
    expect($recipient->fresh())->opened_at->not->toBeNull()->clicked_at->not->toBeNull();

    $this->get(route('email.unsubscribe', $recipient->token))->assertOk()->assertSee('Me désinscrire');
    $this->post(route('email.unsubscribe.confirm', $recipient->token))->assertOk()->assertSee('C’est fait');
    expect($this->amina->fresh()->email_consent)->toBeFalse()
        ->and(Consent::where('user_id', $this->amina->id)->latest('id')->first())->granted->toBeFalse()->source->toBe('unsubscribe_link');
});

it('repeats a recurring automation, stops for contacts who acted, and respects the weekly cap', function () {
    emailing(['weekly_cap' => 2]);
    $campaign = EmailCampaign::factory()->create([
        'status' => CampaignStatus::Scheduled, 'scheduled_at' => now(), 'repeat_every_days' => 15, 'max_runs' => 3, 'stop_when_acted' => true,
    ]);

    $this->artisan('emailing:send');
    expect($campaign->fresh())->status->toBe(CampaignStatus::Scheduled)->run->toBe(1)
        ->and($campaign->fresh()->scheduled_at->toDateString())->toBe(now()->addDays(15)->toDateString());
    Mail::assertSent(CampaignMail::class, 2);

    // Yao pays in between: he is not reminded again.
    Invoice::factory()->create(['user_id' => $this->yao->id, 'entity_id' => $this->creative->id, 'status' => InvoiceStatus::Paid, 'paid_at' => now()->addDay()]);
    $this->travel(15)->days();
    $this->artisan('emailing:send');
    expect(EmailRecipient::where('run', 2)->where('user_id', $this->yao->id)->sole())
        ->status->toBe(RecipientStatus::Skipped)->skip_reason->toBe('A déjà agi')
        ->and(EmailRecipient::where('run', 2)->where('user_id', $this->amina->id)->sole()->status)->toBe(RecipientStatus::Sent);

    // Third and last run; then the automation ends.
    $this->travel(15)->days();
    $this->artisan('emailing:send');
    expect($campaign->fresh())->status->toBe(CampaignStatus::Sent)->run->toBe(3);

    // Weekly cap: a second campaign the same week reaches Amina only up to the cap.
    $other = EmailCampaign::factory()->create(['status' => CampaignStatus::Scheduled, 'scheduled_at' => now()]);
    $third = EmailCampaign::factory()->create(['status' => CampaignStatus::Scheduled, 'scheduled_at' => now()]);
    $this->artisan('emailing:send');
    $this->artisan('emailing:send');
    expect(EmailRecipient::where('user_id', $this->amina->id)->where('sent_at', '>=', now()->subDays(7))->where('status', RecipientStatus::Sent->value)->count())->toBe(2);
});

it('spreads sends beyond the daily quota and waits during quiet hours', function () {
    emailing(['daily_limit' => 3, 'transactional_reserve' => 2]);
    User::factory()->count(2)->create(['email_consent' => true]);
    $campaign = EmailCampaign::factory()->create(['status' => CampaignStatus::Scheduled, 'scheduled_at' => now()]);

    $this->artisan('emailing:send');
    expect(EmailRecipient::where('status', RecipientStatus::Sent->value)->count())->toBe(1)
        ->and(EmailRecipient::where('status', RecipientStatus::Queued->value)->count())->toBe(3)
        ->and($campaign->fresh()->status)->toBe(CampaignStatus::Sending);

    $this->travelTo(now()->addDay()->setTime(22, 0));
    $this->artisan('emailing:send');
    expect(EmailRecipient::where('status', RecipientStatus::Sent->value)->count())->toBe(1);

    $this->travelTo(now()->addDay()->setTime(9, 0));
    $this->artisan('emailing:send');
    expect(EmailRecipient::where('status', RecipientStatus::Sent->value)->count())->toBe(2);
});

it('targets clients, prospects and interests', function () {
    Invoice::factory()->create(['user_id' => $this->amina->id, 'entity_id' => $this->creative->id, 'status' => InvoiceStatus::Paid, 'paid_at' => now()]);
    $this->yao->forceFill(['topics' => ['academy']])->save();
    $query = app(CampaignAudienceQuery::class);

    expect($query(CampaignAudience::Clients)->pluck('id')->all())->toBe([$this->amina->id])
        ->and($query(CampaignAudience::Prospects)->pluck('id')->all())->toBe([$this->yao->id])
        ->and($query(CampaignAudience::All, [Entity::where('slug', 'academy')->value('id')])->pluck('id')->all())->toBe([$this->yao->id])
        ->and($query(CampaignAudience::All, [$this->creative->id])->pluck('id')->all())->toBe([$this->amina->id]);
});

it('records consent at sign-up and in the preferences', function () {
    $this->post(route('register'), [
        'name' => 'Inès', 'email' => 'ines@example.ci', 'password' => 'Un-mot-de-passe-solide-2026',
        'password_confirmation' => 'Un-mot-de-passe-solide-2026', 'terms' => '1',
    ]);
    $ines = User::where('email', 'ines@example.ci')->firstOrFail();
    expect($ines->email_consent)->toBeFalse()->and(Consent::where('user_id', $ines->id)->sole()->source)->toBe('sign-up');

    $ines->markEmailAsVerified();
    $this->actingAs($ines->fresh())->put(route('client.preferences.update'), ['email_consent' => '1', 'topics' => ['creative', 'offers']])->assertRedirect();
    expect($ines->fresh())->email_consent->toBeTrue()->topics->toBe(['creative', 'offers']);
    $this->put(route('client.preferences.update'), ['topics' => ['hacked']])->assertSessionHasErrors('topics.0');
});

it('lets the administrator compose and schedule a campaign, and keeps others out', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');

    livewire(CreateEmailCampaign::class)->fillForm([
        'name' => 'Rentrée', 'subject' => 'Bonjour {{prenom}}', 'body' => 'Nos formations reprennent.', 'audience' => 'all',
    ])->call('create')->assertHasNoFormErrors();
    $campaign = EmailCampaign::sole();
    livewire(ListEmailCampaigns::class)->callTableAction('test', $campaign)->callTableAction('schedule', $campaign);
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Scheduled);
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->user->is($admin) && $mail->recipient === null);

    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $manager->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($manager, 'staff')->get(ListEmailCampaigns::getUrl())->assertForbidden();
});

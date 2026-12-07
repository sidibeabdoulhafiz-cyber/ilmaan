<?php

use App\Enums\BriefStatus;
use App\Models\Brief;
use App\Models\BriefTemplate;
use App\Models\User;
use App\Notifications\DataDeletionRequested;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->client = User::where('email', 'client@ilmaan.test')->firstOrFail();
    $this->client->forceFill(['password' => Hash::make('Ancien-mot-de-passe-9')])->save();
});

it('lets a client update their details but never their sign-in address', function () {
    $this->actingAs($this->client)->get(route('client.profile'))->assertOk()->assertSee('Mon profil');

    $this->put(route('client.profile.update'), ['name' => 'Awa Koné', 'phone' => '07 11 22 33 44', 'email' => 'pirate@example.com'])
        ->assertSessionHasNoErrors();
    expect($this->client->fresh())->name->toBe('Awa Koné')->phone->toBe('+2250711223344')->email->toBe('client@ilmaan.test');
});

it('changes the password only with the current one, and with a strong new one', function () {
    $this->actingAs($this->client);
    $this->put(route('client.profile.password'), ['current_password' => 'faux', 'password' => 'Nouveau-mot-de-passe-7', 'password_confirmation' => 'Nouveau-mot-de-passe-7'])
        ->assertSessionHasErrors('current_password');
    $this->put(route('client.profile.password'), ['current_password' => 'Ancien-mot-de-passe-9', 'password' => 'court', 'password_confirmation' => 'court'])
        ->assertSessionHasErrors('password');
    $this->put(route('client.profile.password'), ['current_password' => 'Ancien-mot-de-passe-9', 'password' => 'Nouveau-mot-de-passe-7', 'password_confirmation' => 'Nouveau-mot-de-passe-7'])
        ->assertSessionHasNoErrors();

    expect(Hash::check('Nouveau-mot-de-passe-7', $this->client->fresh()->password))->toBeTrue();
});

it('gives a client a copy of their own data only, without any secret', function () {
    $template = BriefTemplate::query()->firstOrFail();
    $brief = fn (int $userId): Brief => Brief::create(['brief_template_id' => $template->id, 'entity_id' => $template->entity_id, 'user_id' => $userId, 'status' => BriefStatus::Draft]);
    $brief($this->client->id);
    $brief(User::factory()->create()->id);

    $response = $this->actingAs($this->client)->get(route('client.profile.export'))->assertOk();
    $data = json_decode($response->streamedContent(), true);

    expect($data['account']['email'])->toBe('client@ilmaan.test')
        ->and($data['briefs'])->toHaveCount(1)
        ->and($response->streamedContent())->not->toContain('password')->not->toContain('remember_token');
});

it('sends a deletion request to the administrators once, after the password', function () {
    Notification::fake();
    $this->actingAs($this->client);

    $this->post(route('client.profile.deletion'), ['current_password' => 'faux'])->assertSessionHasErrors('current_password');
    $this->post(route('client.profile.deletion'), ['current_password' => 'Ancien-mot-de-passe-9'])->assertSessionHasNoErrors();
    $this->post(route('client.profile.deletion'), ['current_password' => 'Ancien-mot-de-passe-9']);

    expect($this->client->fresh()->deletion_requested_at)->not->toBeNull();
    Notification::assertSentTimes(DataDeletionRequested::class, 1);
    $this->get(route('client.profile'))->assertSee('Demande envoyée le');
});

it('keeps the profile behind sign-in', function () {
    $this->get(route('client.profile'))->assertRedirect();
    $this->get(route('client.profile.export'))->assertRedirect();
});

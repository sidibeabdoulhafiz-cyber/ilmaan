<?php

use App\Models\User;
use App\Models\VerificationCode;
use App\Notifications\EmailVerificationCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
});

/** The code of the last email sent to the account. */
function lastCode(User $user): string
{
    $code = null;
    Notification::assertSentTo($user, EmailVerificationCode::class, function (EmailVerificationCode $n) use (&$code): bool {
        $code = $n->code;

        return true;
    });

    return (string) $code;
}

it('emails a 6-digit code on sign-up and opens the client space once it is typed', function () {
    $this->post(route('register'), [
        'name' => 'Awa Koné', 'email' => 'awa@example.ci', 'password' => 'Un-mot-de-passe-solide-2026', 'password_confirmation' => 'Un-mot-de-passe-solide-2026', 'terms' => '1',
    ])->assertRedirect();
    $user = User::where('email', 'awa@example.ci')->firstOrFail();

    $code = lastCode($user);
    expect($code)->toMatch('/^\d{6}$/')
        ->and(VerificationCode::sole()->code_hash)->not->toContain($code); // stored hashed

    $this->get(route('client.briefs'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSee('awa@example.ci');

    $this->post(route('verification.check'), ['code' => substr($code, 0, 3).' '.substr($code, 3)])
        ->assertRedirect(route('client.briefs')); // back where the client was going
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(VerificationCode::count())->toBe(0);
    $this->get(route('client.dashboard'))->assertOk();
});

it('counts wrong tries and refuses the code after the last one', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(route('verification.notice'))->assertOk();
    $code = lastCode($user);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $try) {
        $this->post(route('verification.check'), ['code' => $wrong])->assertSessionHasErrors('code');
    }
    $this->post(route('verification.check'), ['code' => $wrong])->assertSessionHasErrors(['code' => 'Ce code n’est plus valable. Demandez-en un nouveau.']);
    $this->post(route('verification.check'), ['code' => $code])->assertSessionHasErrors('code');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('refuses an expired code', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(route('verification.notice'));
    $code = lastCode($user);

    $this->travel(11)->minutes();
    $this->post(route('verification.check'), ['code' => $code])->assertSessionHasErrors(['code' => 'Ce code n’est plus valable. Demandez-en un nouveau.']);
});

it('limits how many codes are sent in an hour', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(route('verification.notice')); // first code

    foreach (range(1, 4) as $send) {
        $this->post(route('verification.resend'))->assertSessionHas('status');
    }
    $this->post(route('verification.resend'))->assertSessionHasErrors(['code' => 'Trop de codes envoyés. Réessayez dans une heure.']);
    Notification::assertSentToTimes($user, EmailVerificationCode::class, 5);
});

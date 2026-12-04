<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('shows French, mobile-ready login and register pages', function () {
    $this->get('/connexion')->assertOk()->assertSee('Email ou téléphone')->assertSee('autocomplete="username"', false);
    $this->get('/inscription')->assertOk()->assertSee('inputmode="tel"', false);
});

it('registers a client with a timestamped terms acceptance and the client role', function () {
    $this->post('/inscription', [
        'name' => 'Awa Koné',
        'email' => 'awa@example.ci',
        'phone' => '07 08 09 10 11',
        'password' => 'motdepasse-solide',
        'password_confirmation' => 'motdepasse-solide',
        'terms' => '1',
    ])->assertRedirect('/espace');

    $user = User::where('email', 'awa@example.ci')->firstOrFail();
    expect($user->phone)->toBe('+2250708091011')
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->hasRole('client'))->toBeTrue()
        ->and($user->isTeamMember())->toBeFalse();
    $this->assertAuthenticatedAs($user, 'web');
});

it('rejects short passwords and missing terms', function () {
    $this->post('/inscription', [
        'name' => 'X', 'email' => 'x@example.ci', 'password' => 'court', 'password_confirmation' => 'court',
    ])->assertSessionHasErrors(['password', 'terms']);
});

it('logs a client in by email or by phone', function (string $login) {
    $this->post('/connexion', ['login' => $login, 'password' => 'Ilmaan-demo-2026!'])->assertRedirect('/espace');
    $this->assertAuthenticated('web');
})->with(['client@ilmaan.test', '+225 07 00 00 00 01', '0700000001']);

it('refuses wrong credentials with a French message and throttles', function () {
    $this->post('/connexion', ['login' => 'client@ilmaan.test', 'password' => 'mauvais-mdp'])
        ->assertSessionHasErrors(['login' => 'Ces identifiants ne correspondent à aucun compte.']);

    foreach (range(1, 5) as $i) {
        $this->post('/connexion', ['login' => 'client@ilmaan.test', 'password' => 'mauvais-mdp']);
    }
    $this->post('/connexion', ['login' => 'client@ilmaan.test', 'password' => 'Ilmaan-demo-2026!'])->assertStatus(429);
});

it('protects the client space and shows the bottom navigation', function () {
    $this->get('/espace')->assertRedirect('/connexion');

    $client = User::where('email', 'client@ilmaan.test')->firstOrFail();
    $this->actingAs($client, 'web')->get('/espace')
        ->assertOk()
        ->assertSee('Bonjour Client démo')
        ->assertSeeInOrder(['Accueil', 'Projets', 'Paiements', 'Messages', 'Profil']);
});

it('regenerates the session on login', function () {
    $this->get('/connexion');
    $before = session()->getId();
    $this->post('/connexion', ['login' => 'client@ilmaan.test', 'password' => 'Ilmaan-demo-2026!']);

    expect(session()->getId())->not->toBe($before);
});

it('does not open the back-office with a client session', function () {
    $client = User::where('email', 'client@ilmaan.test')->firstOrFail();

    $this->actingAs($client, 'web')->get('/admin')->assertRedirect('/admin/login');
});

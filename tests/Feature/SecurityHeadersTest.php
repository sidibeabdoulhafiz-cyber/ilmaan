<?php

use Database\Seeders\EntitySeeder;

beforeEach(fn () => $this->seed(EntitySeeder::class));

it('sends security headers and hides technology hints', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('X-Powered-By')
        ->assertHeaderMissing('Server');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
});

it('never names the stack in public pages or cookies', function (string $path) {
    $response = $this->get($path);
    // Random strings (form token, hashed asset names) may contain a short word by chance: they are left out.
    $html = strtolower((string) preg_replace(['~'.preg_quote(csrf_token(), '~').'~', '~/build/assets/[^"\s]+~'], '', (string) $response->getContent()));

    foreach (['laravel', 'livewire', 'filament', 'generator', 'saspay', 'brevo', 'lws'] as $word) {
        expect($html)->not->toContain($word);
    }

    foreach ($response->headers->getCookies() as $cookie) {
        expect(strtolower($cookie->getName()))->not->toContain('laravel');
    }
})->with(['/', '/creative', '/academy', '/sawa', '/connexion', '/inscription', '/page-qui-n-existe-pas']);

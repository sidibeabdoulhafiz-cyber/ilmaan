<?php

use App\Enums\LegalPageKey;
use App\Models\LegalPage;
use App\Models\LegalPageVersion;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LegalDraftSeeder;
use Illuminate\Support\Facades\URL;

beforeEach(fn () => $this->seed([DatabaseSeeder::class, LegalDraftSeeder::class]));

it('prepares a draft for each legal page without publishing anything', function () {
    expect(LegalPageVersion::count())->toBe(6)
        ->and(LegalPageVersion::whereNotNull('published_at')->count())->toBe(0);

    foreach (LegalPageKey::cases() as $key) {
        $this->get('/'.$key->slug())->assertOk()->assertDontSee('[À COMPLÉTER');
    }
});

it('never touches a page that already has a version', function () {
    $privacy = LegalPage::whereNull('entity_id')->where('key', LegalPageKey::Privacy->value)->firstOrFail();
    LegalPageVersion::where('legal_page_id', $privacy->id)->update(['body' => 'Texte du juriste']);

    $this->seed(LegalDraftSeeder::class);

    expect(LegalPageVersion::count())->toBe(6)
        ->and(LegalPageVersion::where('legal_page_id', $privacy->id)->sole()->body)->toBe('Texte du juriste');
});

it('shows a draft through a signed preview link only, never indexed', function () {
    $draft = LegalPageVersion::query()->whereHas('page', fn ($query) => $query->where('key', LegalPageKey::Cookies->value))->sole();

    $this->get(route('legal.preview', $draft))->assertForbidden();
    $this->get(URL::temporarySignedRoute('legal.preview', now()->addMinutes(30), ['version' => $draft]))
        ->assertOk()->assertSee('referral_device')->assertSee('noindex', false);
});

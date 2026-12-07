<?php

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Entity;
use App\Models\Form;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\URL;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

function pageEditor(string $email): User
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::where('email', $email)->firstOrFail();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

/** @return array<int, array<string, mixed>> */
function landingBlocks(): array
{
    return [
        ['type' => 'hero', 'data' => ['title' => 'Votre marque en 10 jours', 'text' => 'Un accompagnement court et complet.', 'button_label' => 'Démarrer', 'button_url' => '/creative/brief']],
        ['type' => 'services', 'data' => ['title' => 'Ce qui est inclus', 'items' => [['title' => 'Logo', 'text' => 'Trois pistes.']]]],
        ['type' => 'counters', 'data' => ['items' => [['value' => '48 h', 'label' => 'pour une première réponse']]]],
        ['type' => 'cta', 'data' => ['title' => 'On commence ?', 'button_label' => 'Écrire', 'button_url' => '#contact', 'tone' => 'accent']],
        ['type' => 'script', 'data' => ['html' => '<script>alert(1)</script>']],
    ];
}

it('builds a page from blocks, shows it only once published, and lists it for search engines', function () {
    pageEditor('creative@ilmaan.test');

    livewire(CreatePage::class)->fillForm(['entity_id' => $this->creative->id, 'title' => 'Offre lancement', 'slug' => 'offre-lancement', 'blocks' => landingBlocks()])
        ->call('create')->assertHasNoFormErrors();
    $page = Page::sole();
    expect(array_column($page->blocks, 'type'))->toBe(['hero', 'services', 'counters', 'cta'])
        ->and($page->is_published)->toBeFalse()->and($page->versions()->count())->toBe(1);

    $this->get('/creative/offre-lancement')->assertNotFound();
    $this->get(URL::temporarySignedRoute('pages.show', now()->addMinutes(5), ['entitySlug' => 'creative', 'pageSlug' => 'offre-lancement']))
        ->assertOk()->assertSee('Aperçu : cette page n’est pas encore visible')->assertSee('noindex', false);

    $page->update(['is_published' => true, 'publish_at' => now()->addDay()]);
    $this->get('/creative/offre-lancement')->assertNotFound();

    $page->update(['publish_at' => now()->subMinute()]);
    $this->get('/creative/offre-lancement')->assertOk()
        ->assertSee('<h1 id="block-0" class="hero-title rise rise-1 mt-6">Votre marque en 10 jours</h1>', false)
        ->assertSee('Ce qui est inclus')->assertSee('48 h')->assertSee('cta-block--accent', false)->assertDontSee('alert(1)', false);
    $this->get(route('sitemap.entity', 'creative'))->assertSee(url('/creative/offre-lancement'), false);
    $this->get('/academy/offre-lancement')->assertNotFound();
});

it('refuses addresses taken by the site and pages on another entity', function () {
    pageEditor('creative@ilmaan.test');

    livewire(CreatePage::class)->fillForm(['entity_id' => $this->creative->id, 'title' => 'X', 'slug' => 'portfolio'])
        ->call('create')->assertHasFormErrors(['slug']);
    livewire(CreatePage::class)->fillForm(['entity_id' => $this->creative->id, 'title' => 'X', 'slug' => 'mentions-legales'])
        ->call('create')->assertHasFormErrors(['slug']);
    livewire(CreatePage::class)->fillForm(['entity_id' => $this->academy->id, 'title' => 'X', 'slug' => 'x'])
        ->call('create')->assertHasFormErrors(['entity_id']);

    $other = Page::factory()->live()->create(['entity_id' => $this->academy->id]);
    $this->get(EditPage::getUrl(['record' => $other]))->assertNotFound();
});

it('embeds a form of the entity and goes back to an earlier version', function () {
    pageEditor('admin@ilmaan.test');
    $form = Form::query()->active()->where('entity_id', $this->creative->id)->firstOrFail();
    $page = Page::factory()->live()->create(['entity_id' => $this->creative->id, 'slug' => 'contact-rapide', 'title' => 'Première version',
        'blocks' => [['type' => 'form', 'data' => ['form_id' => $form->id]]]]);

    $this->get('/creative/contact-rapide')->assertOk()
        ->assertSee('action="'.$form->publicUrl(submit: true).'"', false)->assertSee('name="source" value="/creative/contact-rapide"', false);

    livewire(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => 'Seconde version', 'blocks' => [['type' => 'cta', 'data' => ['title' => 'Nouveau', 'button_label' => 'Go', 'button_url' => '/creative', 'tone' => 'dark']]]])
        ->call('save')->assertHasNoFormErrors();
    expect($page->fresh()->title)->toBe('Seconde version')->and($page->versions()->count())->toBe(2);

    $first = $page->versions()->oldest('id')->firstOrFail();
    livewire(EditPage::class, ['record' => $page->getRouteKey()])->callAction('versions', ['version_id' => $first->id]);
    expect($page->fresh())->title->toBe('Première version')->blocks->toBe([['type' => 'form', 'data' => ['form_id' => $form->id]]]);
});

<?php

use App\Actions\Portfolio\AddPortfolioImages;
use App\Actions\Portfolio\PublishPortfolioItem;
use App\Enums\PortfolioStatus;
use App\Filament\Resources\PortfolioAlbums\Pages\EditPortfolioAlbum;
use App\Filament\Resources\PortfolioItems\Pages\ListPortfolioItems;
use App\Models\Entity;
use App\Models\PortfolioAlbum;
use App\Models\PortfolioItem;
use App\Models\PortfolioViewStat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Storage::fake('portfolio');
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
});

function uploadToPrivate(int $width = 2400, int $height = 1600, string $name = 'photo.jpg'): string
{
    return UploadedFile::fake()->image($name, $width, $height)->store('portfolio-uploads', 'local');
}

/** A complete, publishable case study with one album of two images. */
function publishedItem(Entity $entity, array $attributes = []): PortfolioItem
{
    $item = PortfolioItem::factory()->create(['entity_id' => $entity->id, 'client_consent' => true, ...$attributes]);
    $album = $item->albums()->create(['title' => 'Logo', 'layout' => 'mosaic']);
    foreach (app(AddPortfolioImages::class)($album, [uploadToPrivate(), uploadToPrivate(800, 600)]) as $image) {
        $image->update(['alt' => 'Logo '.$item->title]);
    }

    return app(PublishPortfolioItem::class)($item->fresh());
}

it('converts uploads to WebP at 480, 1200 and 2000 px without enlarging, with a placeholder, and picks the first as cover', function () {
    $item = PortfolioItem::factory()->create(['entity_id' => $this->creative->id]);
    $album = $item->albums()->create(['title' => 'Logo', 'layout' => 'mosaic']);

    [$large, $small] = app(AddPortfolioImages::class)($album, [uploadToPrivate(2400, 1600), uploadToPrivate(800, 600)]);

    expect($large->sizes)->toBe([480, 1200, 2000])->and($large->width)->toBe(2000)->and($large->height)->toBe(1333)
        ->and($small->sizes)->toBe([480, 800])
        ->and($large->placeholder)->toStartWith('data:image/webp;base64,')
        ->and($item->fresh()->cover_image_id)->toBe($large->id);
    Storage::disk('portfolio')->assertExists($large->path.'-2000.webp');
    expect(Storage::disk('portfolio')->get($large->path.'-480.webp'))->not->toContain('Exif');
    expect(Storage::disk('local')->allFiles('portfolio-uploads'))->toBe([]);
});

it('refuses publication without the client consent, alt texts and a cover', function () {
    $item = PortfolioItem::factory()->create(['entity_id' => $this->creative->id]);
    $album = $item->albums()->create(['title' => 'Logo', 'layout' => 'mosaic']);
    app(AddPortfolioImages::class)($album, [uploadToPrivate()]);

    expect(fn () => app(PublishPortfolioItem::class)($item->fresh()))->toThrow(ValidationException::class);
    expect($item->fresh()->publicationBlockers())->toContain('Cochez « accord de publication du client ».', 'Chaque image doit avoir un texte alternatif.');

    $item->update(['client_consent' => true]);
    $item->images()->update(['alt' => 'Logo Maison Awa']);
    expect(app(PublishPortfolioItem::class)($item->fresh())->status)->toBe(PortfolioStatus::Published);
});

it('shows published work only, with filters, responsive images and structured data', function () {
    $logo = publishedItem($this->creative, ['title' => 'Maison Awa', 'slug' => 'maison-awa', 'category' => 'Logo', 'sector' => 'Restauration']);
    publishedItem($this->creative, ['title' => 'Kora Bank', 'slug' => 'kora-bank', 'category' => 'Affiche', 'sector' => 'Finance']);
    PortfolioItem::factory()->create(['entity_id' => $this->creative->id, 'title' => 'Brouillon secret', 'slug' => 'brouillon']);

    $this->get('/creative/portfolio')->assertOk()->assertSee('Maison Awa')->assertSee('Kora Bank')->assertDontSee('Brouillon secret')->assertSee('Tous les types');
    $this->get('/creative/portfolio?type=Affiche')->assertOk()->assertSee('Kora Bank')->assertDontSee('Maison Awa');
    $this->get('/creative/portfolio?secteur=Restauration')->assertOk()->assertSee('Maison Awa')->assertDontSee('Kora Bank');
    $this->get('/creative/portfolio/brouillon')->assertNotFound();
    $this->get('/creative/portfolio/maison-awa')->assertOk()
        ->assertSee('"@type":"CreativeWork"', false)
        ->assertSee('-2000.webp 2000w', false)
        ->assertSee('alt="Logo Maison Awa"', false)
        ->assertSee('https://wa.me/?text=', false) // share the work
        ->assertSee('data-share-image', false); // share a picture from the full-screen view
    $this->get('/creative')->assertSee('Nos réalisations')->assertSee('Maison Awa');
    expect($logo->isPublished())->toBeTrue();
});

it('shows an honest empty state when nothing is published', function () {
    $this->get('/creative/portfolio')->assertOk()->assertSee('Nos premières réalisations arrivent bientôt');
    $this->get('/creative')->assertDontSee('Tout le portfolio');
});

it('counts views per day without reloads or robots, and unique visitors per session', function () {
    $this->travelTo(today()->setTime(12, 0)); // the 31-minute jump below must stay within the same day
    $item = publishedItem($this->creative);
    $url = route('portfolio.view', $item);
    $browser = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile Safari'];

    $this->withHeaders($browser)->post($url)->assertNoContent();
    $this->withHeaders($browser)->post($url);
    $this->travel(31)->minutes();
    $this->withHeaders($browser)->post($url);
    $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->post($url);

    $stat = PortfolioViewStat::sole();
    expect($stat->views)->toBe(2)->and($stat->visitors)->toBe(1);

    $draft = PortfolioItem::factory()->create(['entity_id' => $this->creative->id]);
    $this->post(route('portfolio.view', $draft))->assertNotFound();
});

it('lets a signed-in client heart a case study and find it in their favourites', function () {
    $item = publishedItem($this->creative, ['title' => 'Maison Awa', 'slug' => 'maison-awa']);
    $client = User::factory()->create();

    $this->post(route('portfolio.react', $item))->assertRedirect(route('login'));
    $this->actingAs($client)->postJson(route('portfolio.react', $item))->assertOk()->assertJson(['hearted' => true, 'count' => 1]);
    $this->get(route('client.favorites'))->assertOk()->assertSee('Maison Awa');
    $this->postJson(route('portfolio.react', $item))->assertJson(['hearted' => false, 'count' => 0]);
    $this->get(route('client.favorites'))->assertDontSee('Maison Awa');

    $draft = PortfolioItem::factory()->create(['entity_id' => $this->creative->id]);
    $this->postJson(route('portfolio.react', $draft))->assertForbidden();
});

it('lets an editor change a case study without publishing it, and scopes the list to the staff entities', function () {
    $item = publishedItem($this->creative);
    $editor = User::factory()->create();
    $editor->assignRole('editor');
    $academyManager = User::factory()->create();
    $academyManager->assignRole('academy-manager');

    expect($editor->can('update', $item))->toBeTrue()->and($editor->can('publish', $item))->toBeFalse()
        ->and($academyManager->can('update', $item))->toBeFalse();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($academyManager, 'staff');
    livewire(ListPortfolioItems::class)->assertCanNotSeeTableRecords([$item]);
});

it('uploads several images at once from the album page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $item = PortfolioItem::factory()->create(['entity_id' => $this->creative->id]);
    $album = PortfolioAlbum::create(['portfolio_item_id' => $item->id, 'title' => 'Maquettes', 'layout' => 'mockups']);
    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');

    livewire(EditPortfolioAlbum::class, ['record' => $album->id])
        ->callAction('upload', ['images' => [UploadedFile::fake()->image('a.jpg', 1600, 900), UploadedFile::fake()->image('b.png', 900, 1600)]])
        ->assertHasNoActionErrors();

    expect($album->images()->count())->toBe(2)->and($item->fresh()->cover_image_id)->not->toBeNull();
});

<?php

use App\Enums\LogoType;
use App\Enums\PortfolioStatus;
use App\Filament\Resources\LogoBandItems\Pages\ManageLogoBandItems;
use App\Models\Entity;
use App\Models\LogoBandItem;
use App\Models\PortfolioItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

it('shows only the entity’s published logos with display consent, still under six', function () {
    $shown = LogoBandItem::factory()->shown()->create(['name' => 'Orange Côte d’Ivoire']);
    $shown->entities()->attach($this->creative);
    LogoBandItem::factory()->create(['name' => 'Sans accord', 'is_published' => true])->entities()->attach($this->creative);
    LogoBandItem::factory()->shown()->create(['name' => 'Logo Academy'])->entities()->attach($this->academy);

    $this->get('/creative')->assertOk()
        ->assertSee('Ils nous font confiance')
        ->assertSee('alt="Orange Côte d’Ivoire"', false)
        ->assertSee('width="240" height="80" loading="lazy"', false)
        ->assertDontSee('Sans accord')->assertDontSee('Logo Academy')
        ->assertDontSee('data-marquee', false);

    $this->get('/creative/portfolio')->assertSee('alt="Orange Côte d’Ivoire"', false);
});

it('scrolls from six logos with a pause button and a hidden copy, and links to the case study', function () {
    $item = PortfolioItem::factory()->for($this->creative)->create(['status' => PortfolioStatus::Published, 'published_at' => now()]);
    LogoBandItem::factory()->shown()->count(5)->create()->each(fn (LogoBandItem $logo) => $logo->entities()->attach($this->creative));
    LogoBandItem::factory()->shown()->create(['portfolio_item_id' => $item->id])->entities()->attach($this->creative);

    $this->get('/creative')->assertOk()
        ->assertSee('data-marquee', false)
        ->assertSee('Mettre en pause')
        ->assertSee('<ul class="logo-list" aria-hidden="true">', false)
        ->assertSee('href="'.$item->publicUrl().'"', false);
});

it('splits the band by type with editable titles, or hides it when turned off', function () {
    LogoBandItem::factory()->shown()->create()->entities()->attach($this->creative);
    LogoBandItem::factory()->shown()->create(['type' => LogoType::Institutional])->entities()->attach($this->creative);

    $setting = $this->creative->settings()->where('key', 'logo_band')->firstOrFail();
    $setting->update(['value' => [...$setting->value, 'split_by_type' => true, 'titles' => ['institutional' => 'Ils nous soutiennent']]]);
    $this->get('/creative')->assertSee('Ils nous font confiance')->assertSee('Ils nous soutiennent');

    $setting->update(['value' => [...$setting->value, 'enabled' => false]]);
    $this->get('/creative')->assertDontSee('logo-band', false);
});

it('lets the team add a logo, made light, and refuses to publish it without the brand’s consent', function () {
    Storage::fake('site');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');
    $data = [
        'name' => 'Marque partenaire', 'type' => LogoType::Partner->value, 'entities' => [$this->creative->id],
        'logo_path' => UploadedFile::fake()->image('logo.png', 1200, 600), 'is_published' => true,
    ];

    livewire(ManageLogoBandItems::class)->callAction('create', data: $data)->assertHasActionErrors(['is_published']);
    expect(LogoBandItem::count())->toBe(0);

    livewire(ManageLogoBandItems::class)->callAction('create', data: [...$data, 'display_consent' => true])->assertHasNoActionErrors();

    $logo = LogoBandItem::sole();
    expect($logo->logo_path)->toEndWith('.webp')->and($logo->logo_height)->toBeLessThanOrEqual(160)
        ->and($logo->logo_on_dark)->toBeFalse()
        ->and($logo->entities->pluck('id')->all())->toBe([$this->creative->id]);
    Storage::disk('site')->assertExists($logo->logo_path);
});

it('sets a white logo on a see-through background on a dark tile', function () {
    Storage::fake('site');
    $image = imagecreatetruecolor(400, 200);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagefilledrectangle($image, 40, 40, 360, 160, imagecolorallocate($image, 255, 255, 255));
    ob_start();
    imagepng($image);
    Storage::disk('site')->put(LogoBandItem::UPLOADS.'/blanc.png', (string) ob_get_clean());

    $logo = LogoBandItem::factory()->shown()->create(['name' => 'Marque Blanche', 'logo_path' => LogoBandItem::UPLOADS.'/blanc.png']);
    $logo->entities()->attach($this->creative);

    expect($logo->logo_on_dark)->toBeTrue()->and($logo->logo_path)->toStartWith('logos/marque-blanche-');
    Storage::disk('site')->assertMissing(LogoBandItem::UPLOADS.'/blanc.png');
    $this->get('/creative')->assertSee('logo-item shrink-0 logo-item--dark', false);
});

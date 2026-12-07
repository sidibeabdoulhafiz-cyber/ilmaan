<?php

use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Entities\Pages\EditEntityContent;
use App\Filament\Resources\Packs\Pages\EditPack;
use App\Models\AppSetting;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::where('email', 'admin@ilmaan.test')->firstOrFail();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'staff');
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

it('illustrates a course with a cover shown on its card, its page and its shared link, and replaces it cleanly', function () {
    Storage::fake('portfolio');

    livewire(CreateCourse::class)->fillForm([
        'entity_id' => $this->academy->id, 'title' => 'Gestion de projet', 'slug' => 'gestion-de-projet', 'price' => 150000, 'is_published' => true,
        'cover_upload' => UploadedFile::fake()->image('salle.jpg', 1600, 900), 'cover_alt' => 'Participants en atelier autour d’une table',
    ])->call('create')->assertHasNoFormErrors();

    $course = Course::sole();
    expect($course->cover_sizes)->toBe([480, 1200, 1600]);
    $first = $course->cover_path;
    $this->get('/academy')->assertOk()->assertSee($course->coverUrl(1200), false)->assertSee('Participants en atelier autour d’une table');
    $this->get($course->publicUrl())->assertOk()->assertSee('hero--photo', false)
        ->assertSee('<meta property="og:image" content="'.url($course->coverUrl(1200)).'"', false)
        ->assertSee('"image":"'.url($course->coverUrl(1600)).'"', false);

    livewire(EditCourse::class, ['record' => $course->getRouteKey()])
        ->fillForm(['cover_upload' => UploadedFile::fake()->image('new.jpg', 800, 450)])->call('save')->assertHasNoFormErrors();
    expect($course->fresh()->cover_path)->not->toBe($first);
    Storage::disk('portfolio')->assertMissing($first.'-1200.webp');
});

it('asks for a description with every cover, and keeps the plain look without one', function () {
    $pack = Pack::where('is_published', true)->firstOrFail();

    livewire(EditPack::class, ['record' => $pack->getRouteKey()])
        ->fillForm(['cover_upload' => UploadedFile::fake()->image('p.jpg', 800, 450), 'cover_alt' => ''])->call('save')
        ->assertHasFormErrors(['cover_alt']);
    $this->get($pack->publicUrl())->assertOk()->assertSee('hero--aurora', false)->assertDontSee('hero-photo', false);
});

it('puts a photo behind an entity’s main title, with a phone version, and on its portal card', function () {
    Storage::fake('site');

    livewire(EditEntityContent::class, ['record' => $this->academy->getRouteKey()])
        ->fillForm([
            'hero.image' => UploadedFile::fake()->image('large.jpg', 2000, 1000),
            'hero.mobile_image' => UploadedFile::fake()->image('tall.jpg', 900, 1200),
            'hero.image_alt' => '',
        ])->call('save')->assertHasFormErrors(['hero.image_alt']);

    livewire(EditEntityContent::class, ['record' => $this->academy->getRouteKey()])
        ->fillForm([
            'hero.image' => UploadedFile::fake()->image('large.jpg', 2000, 1000),
            'hero.mobile_image' => UploadedFile::fake()->image('tall.jpg', 900, 1200),
            'hero.image_alt' => 'Salle de formation lumineuse',
        ])->call('save')->assertHasNoFormErrors();

    $hero = AppSetting::where('entity_id', $this->academy->id)->where('key', 'hero')->value('value');
    expect($hero['image'])->toStartWith('/media/site/academy/')->and($hero['mobile_image'])->toStartWith('/media/site/academy/');

    $this->get('/academy')->assertOk()->assertSee('hero--photo', false)
        ->assertSee('<source media="(max-width: 639px)" srcset="'.$hero['mobile_image'].'">', false)->assertSee('Salle de formation lumineuse');
    $this->get('/')->assertOk()->assertSee('index-row--photo', false)->assertSee($hero['image'], false);
});

it('adds a light hero video that needs a photo and only loads on wide screens', function () {
    Storage::fake('site');
    $video = UploadedFile::fake()->create('boucle.mp4', 900, 'video/mp4');

    livewire(EditEntityContent::class, ['record' => $this->academy->getRouteKey()])
        ->fillForm(['hero.video' => $video, 'hero.image_alt' => 'Salle'])->call('save')->assertHasFormErrors(['hero.image']);

    livewire(EditEntityContent::class, ['record' => $this->academy->getRouteKey()])
        ->fillForm(['hero.video' => $video, 'hero.image' => UploadedFile::fake()->image('large.jpg', 2000, 1000), 'hero.image_alt' => 'Salle'])
        ->call('save')->assertHasNoFormErrors();

    $hero = AppSetting::where('entity_id', $this->academy->id)->where('key', 'hero')->value('value');
    $this->get('/academy')->assertOk()
        ->assertSee('data-src="'.$hero['video'].'" muted loop playsinline preload="none"', false)
        ->assertSee('(min-width: 64rem) and (prefers-reduced-motion: no-preference)', false)
        ->assertDontSee('<video src=', false);
});

it('marks the courses about artificial intelligence with a discreet badge', function () {
    $course = Course::factory()->create(['entity_id' => $this->academy->id, 'is_published' => true, 'about_ai' => true, 'title' => 'IA au bureau', 'slug' => 'ia-au-bureau']);
    Course::factory()->create(['entity_id' => $this->academy->id, 'is_published' => true, 'about_ai' => false, 'title' => 'Comptabilité', 'slug' => 'compta']);

    $page = $this->get('/academy')->assertOk()->getContent();
    expect(substr_count($page, 'class="ai-badge"'))->toBe(1);
    $this->get($course->publicUrl())->assertSee('<span class="ai-badge ai-badge--dark">IA</span>', false);
});

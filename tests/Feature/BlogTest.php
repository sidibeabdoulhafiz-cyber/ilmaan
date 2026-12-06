<?php

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Entity;
use App\Models\Post;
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

function blogAuthor(string $email): User
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::where('email', $email)->firstOrFail();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

it('lists only the published articles of the entity, newest first, on its page and its home', function () {
    $old = Post::factory()->create(['title' => 'Choisir ses couleurs', 'published_at' => now()->subDays(5)]);
    $new = Post::factory()->create(['title' => 'Préparer son brief', 'published_at' => now()->subDay()]);
    Post::factory()->draft()->create(['title' => 'Brouillon secret']);
    Post::factory()->create(['title' => 'Programmé demain', 'published_at' => now()->addDay()]);
    Post::factory()->create(['title' => 'Former son équipe', 'entity_id' => $this->academy->id]);

    $this->get('/creative/conseils')->assertOk()
        ->assertSeeInOrder(['Préparer son brief', 'Choisir ses couleurs'])
        ->assertDontSee('Brouillon secret')->assertDontSee('Programmé demain')->assertDontSee('Former son équipe')
        ->assertSee('<link rel="canonical" href="'.url('/creative/conseils').'">', false);
    $this->get('/creative')->assertOk()->assertSee('Préparer son brief')->assertSee(route('posts.index', 'creative'), false);
    $this->get('/creative/conseils/'.Post::where('title', 'Brouillon secret')->value('slug'))->assertNotFound();
    $this->get('/academy/conseils/'.$new->slug)->assertNotFound();
});

it('shows an article with its search data and related articles', function () {
    $first = Post::factory()->create(['title' => 'Un', 'excerpt' => 'Le chapô de l’article.', 'body' => "Texte.\n\n## Une partie\n\n<script>alert(1)</script>"]);
    $chosen = Post::factory()->create(['title' => 'Deux']);
    $latest = Post::factory()->create(['title' => 'Trois']);
    $first->update(['related_post_ids' => [$chosen->id]]);

    $this->get($first->publicUrl())->assertOk()
        ->assertSee('<h2>Une partie</h2>', false)->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('"@type":"BlogPosting"', false)->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('Le chapô de l’article.')->assertSee('1 min de lecture')
        ->assertSeeInOrder(['À lire aussi', 'Deux', 'Trois']);
    expect($first->related()->pluck('id')->all())->toBe([$chosen->id, $latest->id]);
});

it('lists the articles and courses in the sitemap', function () {
    $post = Post::factory()->create();
    Post::factory()->draft()->create(['slug' => 'brouillon']);

    $this->get(route('sitemap.entity', 'creative'))->assertOk()
        ->assertSee(url('/creative/conseils'), false)->assertSee($post->publicUrl(), false)->assertDontSee('brouillon');
});

it('lets an entity manager write, illustrate and publish articles for their entity only', function () {
    Storage::fake('portfolio');
    blogAuthor('creative@ilmaan.test');

    livewire(CreatePost::class)->fillForm([
        'entity_id' => $this->creative->id, 'title' => 'Réussir son logo', 'slug' => 'reussir-son-logo', 'body' => 'Un bon logo se lit vite.',
        'cover_upload' => UploadedFile::fake()->image('cover.jpg', 1600, 900), 'cover_alt' => 'Esquisses de logo sur une table', 'is_published' => true,
    ])->call('create')->assertHasNoFormErrors();

    $post = Post::sole();
    expect($post)->is_published->toBeTrue()->published_at->not->toBeNull()->cover_sizes->toBe([480, 1200, 1600])
        ->and($post->author_id)->toBe(User::where('email', 'creative@ilmaan.test')->value('id'));
    Storage::disk('portfolio')->assertExists($post->cover_path.'-1200.webp');

    livewire(CreatePost::class)->fillForm(['entity_id' => $this->academy->id, 'title' => 'X', 'slug' => 'x', 'body' => 'X'])
        ->call('create')->assertHasFormErrors(['entity_id']);
    livewire(CreatePost::class)->fillForm(['entity_id' => $this->creative->id, 'title' => 'Sans texte', 'slug' => 'sans-texte', 'body' => 'X',
        'cover_upload' => UploadedFile::fake()->image('c.jpg', 800, 450)])->call('create')->assertHasFormErrors(['cover_alt']);

    $other = Post::factory()->create(['entity_id' => $this->academy->id]);
    livewire(ListPosts::class)->assertCanSeeTableRecords([$post])->assertCanNotSeeTableRecords([$other]);
    $this->get(EditPost::getUrl(['record' => $other]))->assertNotFound(); // outside their entities: invisible
});

it('keeps writers without the publish right from publishing', function () {
    User::factory()->create(['email' => 'editor@ilmaan.test'])->assignRole('editor');
    blogAuthor('editor@ilmaan.test');
    livewire(CreatePost::class)->fillForm(['entity_id' => $this->creative->id, 'title' => 'Idée', 'slug' => 'idee', 'body' => 'Brouillon.', 'is_published' => true])
        ->call('create')->assertHasNoFormErrors();

    expect(Post::sole()->is_published)->toBeFalse();
});

<?php

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Entity;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

function testimonialStaff(string $email): User
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::where('email', $email)->firstOrFail();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

it('shows only consented, published testimonials on their own entity’s home page', function () {
    Testimonial::factory()->shown()->create(['entity_id' => $this->creative->id, 'author_name' => 'Awa Koné', 'author_role' => 'Gérante', 'quote' => 'Un logo qui nous ressemble.', 'rating' => 5]);
    Testimonial::factory()->create(['entity_id' => $this->creative->id, 'quote' => 'Brouillon sans accord', 'is_published' => true]);
    Testimonial::factory()->shown()->create(['entity_id' => $this->academy->id, 'quote' => 'Formation très claire.']);

    $this->get('/creative')->assertOk()->assertSee('Ils en parlent mieux que nous')->assertSee('Un logo qui nous ressemble.')
        ->assertSee('Awa Koné')->assertSee('AK')->assertSee('Note : 5/5')
        ->assertDontSee('Brouillon sans accord')->assertDontSee('Formation très claire.');
    $this->get('/soft')->assertDontSee('temoignages', false);
});

it('refuses to publish without the client’s consent and keeps a manager on their own entities', function () {
    testimonialStaff('creative@ilmaan.test');

    livewire(ManageTestimonials::class)->callAction('create', [
        'entity_id' => $this->creative->id, 'quote' => 'Merci !', 'author_name' => 'Client', 'is_published' => true,
    ])->assertHasActionErrors(['is_published']);

    livewire(ManageTestimonials::class)->callAction('create', [
        'entity_id' => $this->creative->id, 'quote' => 'Merci !', 'author_name' => 'Client', 'display_consent' => true, 'is_published' => true,
    ])->assertHasNoActionErrors();
    expect(Testimonial::sole())->is_published->toBeTrue();

    livewire(ManageTestimonials::class)->callAction('create', [
        'entity_id' => $this->academy->id, 'quote' => 'X', 'author_name' => 'Y',
    ])->assertHasActionErrors(['entity_id']);

    $other = Testimonial::factory()->create(['entity_id' => $this->academy->id]);
    livewire(ManageTestimonials::class)->assertCanNotSeeTableRecords([$other]);
});

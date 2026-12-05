<?php

use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Pack;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\FormAutoReply;
use App\Notifications\FormSubmitted;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    Storage::fake('local');
});

function validQuoteRequest(array $overrides = []): array
{
    return ['fields' => array_merge([
        'name' => 'Awa Koné', 'email' => 'Awa@Example.ci', 'phone' => '07 07 07 07 07',
        'service' => 'Design graphique', 'message' => 'Une affiche pour un concert.',
    ], $overrides)];
}

it('renders the Creative quote form from the database with mobile keyboards', function () {
    $this->get('/creative/formulaires/devis')->assertOk()
        ->assertSee('Demander un devis')
        ->assertSee('inputmode=tel', false)
        ->assertSee('Motion design et vidéo');
});

it('stores a valid request with tracking data and notifies the configured recipient', function () {
    $this->post('/creative/formulaires/devis?utm_source=facebook', validQuoteRequest() + [
        'source' => '/creative', 'utm_source' => 'facebook',
        'fields' => validQuoteRequest(['attachment' => UploadedFile::fake()->create('brief.pdf', 100, 'application/pdf')])['fields'],
    ], ['User-Agent' => 'Mozilla/5.0 (iPhone) Mobile'])->assertRedirect()->assertSessionHas('form_ok');

    $submission = FormSubmission::sole();
    expect($submission->email)->toBe('awa@example.ci')
        ->and($submission->answer('phone'))->toBe('+2250707070707')
        ->and($submission->status)->toBe(SubmissionStatus::New)
        ->and($submission->device)->toBe('mobile')
        ->and($submission->source_path)->toBe('/creative')
        ->and($submission->utm)->toBe(['utm_source' => 'facebook']);
    Storage::disk('local')->assertExists($submission->answer('attachment'));
    Notification::assertSentTo(new AnonymousNotifiable, FormSubmitted::class,
        fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === ['contact.ilmaancreative@gmail.com']);
    Notification::assertNotSentTo(new AnonymousNotifiable, FormAutoReply::class);
});

it('validates on the server with clear French messages', function () {
    $this->from('/creative/formulaires/devis')
        ->post('/creative/formulaires/devis', validQuoteRequest(['email' => 'pas-un-email', 'service' => 'Inventé', 'phone' => '123']))
        ->assertSessionHasErrors(['email', 'service', 'phone']);

    expect(FormSubmission::count())->toBe(0);
});

it('drops honeypot submissions silently', function () {
    $this->post('/creative/formulaires/devis', validQuoteRequest() + ['website' => 'http://spam'])->assertSessionHas('form_ok');

    expect(FormSubmission::count())->toBe(0);
});

it('ignores conditional fields that are not shown', function () {
    $form = Form::where('slug', 'devis')->firstOrFail();
    $form->fields()->create(['type' => 'text', 'name' => 'event_name', 'label' => 'Nom de l’événement', 'is_required' => true,
        'conditions' => [['field' => 'service', 'values' => ['Communication événementielle']]], 'sort_order' => 50]);

    $this->post('/creative/formulaires/devis', validQuoteRequest())->assertSessionHasNoErrors();
    $this->post('/creative/formulaires/devis', validQuoteRequest(['service' => 'Communication événementielle']))
        ->assertSessionHasErrors('event_name');
});

it('sends the automatic reply written in the admin', function () {
    Form::where('slug', 'devis')->update(['autoreply_subject' => 'Bien reçu', 'autoreply_body' => 'Merci, nous revenons vers vous.']);

    $this->post('/creative/formulaires/devis', validQuoteRequest());

    Notification::assertSentTo(new AnonymousNotifiable, FormAutoReply::class,
        fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'awa@example.ci');
});

it('asks for a service only, without mixing in packs', function () {
    $this->get('/creative/formulaires/devis')->assertOk()
        ->assertSee('Prestation souhaitée')
        ->assertDontSee('Pack qui vous intéresse');
});

it('converts a request into a client and a draft quote with the chosen pack', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $pack = Pack::where('slug', 'starter')->firstOrFail();
    $pack->update(['price' => 150000]);
    // A pack field is not in the starter quote form; an admin can still add one to a dedicated form.
    Form::where('slug', 'devis')->firstOrFail()->fields()->create(['type' => 'pack', 'name' => 'pack', 'label' => 'Pack', 'sort_order' => 99]);
    $this->post('/creative/formulaires/devis', validQuoteRequest(['pack' => (string) $pack->id]));
    $submission = FormSubmission::sole();

    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ViewFormSubmission::class, ['record' => $submission->id])->callAction('convert');

    $quote = Quote::sole();
    $client = User::where('email', 'awa@example.ci')->firstOrFail();
    expect($quote->user_id)->toBe($client->id)
        ->and($quote->total)->toBe(150000)
        ->and($client->hasRole('client'))->toBeTrue()
        ->and($submission->fresh()->quote_id)->toBe($quote->id)
        ->and($submission->fresh()->status)->toBe(SubmissionStatus::InProgress);
});

it('scopes requests to the staff member’s entities and protects attached files', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->post('/creative/formulaires/devis', validQuoteRequest(['attachment' => UploadedFile::fake()->image('logo.png')]));
    $this->post('/formulaires/contact', ['fields' => ['name' => 'Yao', 'email' => 'yao@example.ci', 'topic' => 'Autre', 'message' => 'Bonjour']]);
    [$creativeRequest, $portalRequest] = FormSubmission::orderBy('id')->get()->all();

    $manager = User::where('email', 'creative@ilmaan.test')->firstOrFail();
    $this->actingAs($manager, 'staff');
    livewire(ListFormSubmissions::class)->assertCanSeeTableRecords([$creativeRequest])->assertCanNotSeeTableRecords([$portalRequest]);

    $this->actingAs($manager, 'staff')->get(route('admin.form-files', [$creativeRequest, 'attachment']))->assertOk();
    $this->actingAs($manager, 'staff')->get(route('admin.form-files', [$portalRequest, 'attachment']))->assertForbidden();
    $client = User::factory()->create();
    $this->actingAs($client, 'staff')->get(route('admin.form-files', [$creativeRequest, 'attachment']))->assertForbidden();
});

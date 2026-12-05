<?php

use App\Actions\Briefs\SubmitBrief;
use App\Enums\BriefStatus;
use App\Filament\Resources\Briefs\Pages\ListBriefs;
use App\Filament\Resources\Briefs\Pages\ViewBrief;
use App\Livewire\BriefWizard;
use App\Models\Brief;
use App\Models\BriefTemplate;
use App\Models\Pack;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\BriefSubmitted;
use App\Notifications\ProjectMessage;
use App\Support\BriefSummary;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    Storage::fake('local');
    $this->client = User::factory()->create();
    $this->logo = BriefTemplate::where('slug', 'logo')->firstOrFail();
});

function startBrief(User $client, BriefTemplate $template, ?Pack $pack = null): Brief
{
    test()->actingAs($client)->get(route('client.briefs.start', array_filter(['template' => $template->id, 'pack' => $pack?->id])))->assertRedirect();

    return Brief::where('user_id', $client->id)->latest('id')->firstOrFail();
}

it('lists the service templates and sends guests to sign in before starting', function () {
    $this->get('/creative/brief')->assertOk()->assertSee('Logo')->assertSee('Affiche');
    // A chosen pack goes straight to its own questionnaire, with no screen in between (D026).
    $starter = Pack::where('slug', 'starter')->firstOrFail();
    $this->get('/creative/brief?pack=starter')->assertRedirect(route('client.briefs.start', ['template' => $this->logo->id, 'pack' => $starter->id]));
    // A pack with no questionnaire of its own and several possible ones still shows the choice.
    $starter->update(['brief_template_id' => null]);
    $this->get('/creative/brief?pack=starter')->assertOk()->assertSee('Logo')->assertDontSee('Affiche')->assertSee('Pack choisi : Starter');
    $this->get(route('client.briefs.start', ['template' => $this->logo->id]))->assertRedirect(route('login'));
    // The visitor is told why the brief asks for an account.
    $this->get(route('login'))->assertSee('pour commencer votre brief');
});

it('resumes the same draft instead of opening a new brief', function () {
    $first = startBrief($this->client, $this->logo);
    $second = startBrief($this->client, $this->logo);

    expect($second->id)->toBe($first->id)->and(Brief::count())->toBe(1);
});

it('saves every answer on the server as it is typed and resumes at the last step', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])
        ->set('answers.company_name', '  Maison Awa ')
        ->call('next')
        ->assertSet('step', 1);

    expect($brief->fresh()->answerMap()['company_name'])->toBe('Maison Awa')
        ->and($brief->fresh()->current_step)->toBe(1);
    livewire(BriefWizard::class, ['brief' => $brief->fresh()])->assertSet('step', 1)->assertSet('answers.company_name', 'Maison Awa');
});

it('saves the answers when the browser sends them all at once', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])
        ->assertSet('answers.style', [])
        ->set('answers', ['company_name' => 'Maison Awa', 'activity' => 'Jus naturels', 'style' => ['Moderne']])
        ->call('next')
        ->assertSet('step', 1)
        ->assertHasNoErrors();

    expect($brief->fresh()->answerMap())->toMatchArray(['company_name' => 'Maison Awa', 'activity' => 'Jus naturels', 'style' => ['Moderne']]);
});

it('follows the chosen pack: a tournament pack opens tournament questions and never asks the pack or budget again', function () {
    $pack = Pack::whereHas('category', fn ($q) => $q->where('slug', 'tournoi'))->firstOrFail();
    $brief = startBrief($this->client, BriefTemplate::where('slug', 'tournoi')->firstOrFail(), $pack);
    $this->actingAs($this->client);

    $asked = collect(BriefSummary::visibleQuestions($brief->fresh(), []))->pluck('name');

    expect($asked)->toHaveCount(7) // the logo upload only shows once the client says the tournament has one
        ->toContain('tournament_name', 'dates', 'constraints')
        ->not->toContain('pack')->not->toContain('budget')->not->toContain('company_name')->not->toContain('activity');
});

it('blocks the next step until a required question is answered', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])->call('next')->assertHasErrors('answers.company_name')->assertSet('step', 0);
});

it('shows a conditional question only when it applies', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);
    $wizard = livewire(BriefWizard::class, ['brief' => $brief]);

    $total = fn () => $wizard->viewData('total');
    $before = $total();
    $wizard->set('answers.has_logo', 'Oui');
    expect($total())->toBe($before + 1);
});

it('restores answers typed offline', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])
        ->call('restoreLocal', ['company_name' => 'Hors ligne', 'unknown' => 'x', 'style' => ['Moderne']]);

    expect($brief->fresh()->answerMap())->toMatchArray(['company_name' => 'Hors ligne', 'style' => ['Moderne']])
        ->not->toHaveKey('unknown');
});

it('submits a complete brief: locked, team notified, draft quote from the pack, PDF summary', function () {
    $pack = Pack::where('slug', 'starter')->firstOrFail();
    $pack->update(['price' => 150000]);
    $brief = startBrief($this->client, $this->logo, $pack);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])
        ->set('answers.company_name', 'Maison Awa')
        ->set('answers.activity', 'Jus naturels')
        ->set('answers.logo_text', 'Maison Awa')
        ->set('answers.has_logo', 'Oui')
        ->set('upload', null)
        ->set('answers.style', ['Moderne', 'Minimaliste'])
        ->call('goTo', 99)
        ->call('next')
        ->assertSet('reviewing', true)
        ->assertSee('Questions laissées vides')
        ->call('submit')
        ->assertRedirect(route('client.briefs.show', $brief));

    $brief->refresh();
    $quote = Quote::sole();
    expect($brief->status)->toBe(BriefStatus::Submitted)
        ->and($brief->quote_id)->toBe($quote->id)
        ->and($quote->total)->toBe(150000);
    Notification::assertSentTo(User::where('email', 'creative@ilmaan.test')->firstOrFail(), BriefSubmitted::class);
    Notification::assertSentTo(User::where('email', 'admin@ilmaan.test')->firstOrFail(), BriefSubmitted::class); // every brief reaches the admin

    $this->get(route('client.briefs.show', $brief))->assertOk()->assertSee('Moderne, Minimaliste');
    $this->get(route('client.briefs.pdf', $brief))->assertOk()->assertHeader('content-type', 'application/pdf');
    livewire(BriefWizard::class, ['brief' => $brief])->assertForbidden();
});

it('refuses to submit when a required answer is missing', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);

    livewire(BriefWizard::class, ['brief' => $brief])->set('answers.company_name', 'Maison Awa')->call('submit')->assertHasErrors();
    expect($brief->fresh()->status)->toBe(BriefStatus::Draft);
});

it('stores reference images privately', function () {
    $brief = startBrief($this->client, $this->logo);
    $this->actingAs($this->client);
    $wizard = livewire(BriefWizard::class, ['brief' => $brief])->set('answers.has_logo', 'Oui')->call('goTo', 4);

    $wizard->set('upload', UploadedFile::fake()->image('logo.png'));

    $path = $brief->fresh()->answerMap()['current_logo'];
    expect($path)->toStartWith('brief-uploads/'.$brief->id.'/');
    Storage::disk('local')->assertExists($path);
});

it('never lets another client or the administrator fill someone’s brief', function () {
    $brief = startBrief($this->client, $this->logo);

    $this->actingAs(User::factory()->create())->get(route('client.briefs.show', $brief))->assertForbidden();
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail());
    livewire(BriefWizard::class, ['brief' => $brief])->assertForbidden();
});

it('shows submitted briefs to the entity team with their answers', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $brief = startBrief($this->client, $this->logo);
    foreach (['company_name' => 'Maison Awa', 'activity' => 'Jus', 'logo_text' => 'Maison Awa', 'has_logo' => 'Non'] as $name => $value) {
        $brief->answers()->create(['brief_question_id' => $this->logo->questions()->where('name', $name)->value('id'), 'value' => $value]);
    }
    app(SubmitBrief::class)($brief);

    $this->actingAs(User::where('email', 'creative@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ListBriefs::class)->assertCanSeeTableRecords([$brief]);
    livewire(ViewBrief::class, ['record' => $brief->id])->assertSee('Maison Awa')->callAction('validate');
    expect($brief->fresh()->status)->toBe(BriefStatus::Validated);
});

it('lets the administrator answer a brief: the reply joins the project thread and the client is emailed', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $brief = startBrief($this->client, $this->logo);
    foreach (['company_name' => 'Maison Awa', 'activity' => 'Jus', 'logo_text' => 'Maison Awa', 'has_logo' => 'Non'] as $name => $value) {
        $brief->answers()->create(['brief_question_id' => $this->logo->questions()->where('name', $name)->value('id'), 'value' => $value]);
    }
    app(SubmitBrief::class)($brief);
    $project = Project::where('brief_id', $brief->id)->sole();

    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ViewBrief::class, ['record' => $brief->id])
        ->callAction('reply', ['body' => 'Merci, nous démarrons lundi.'])
        ->assertHasNoActionErrors();

    expect($project->comments()->sole())->body->toBe('Merci, nous démarrons lundi.')->from_team->toBeTrue();
    Notification::assertSentTo($this->client, ProjectMessage::class);
});

it('lets a client delete their own draft, never a sent brief or someone else’s', function () {
    $brief = startBrief($this->client, $this->logo);
    Storage::disk('local')->put('brief-uploads/'.$brief->id.'/logo.png', 'x');

    $this->actingAs(User::factory()->create())->delete(route('client.briefs.destroy', $brief))->assertForbidden();
    $this->actingAs($this->client)->get(route('client.briefs'))->assertSee('Supprimer');
    $this->delete(route('client.briefs.destroy', $brief))->assertRedirect(route('client.briefs'));
    expect(Brief::find($brief->id))->toBeNull();
    Storage::disk('local')->assertMissing('brief-uploads/'.$brief->id.'/logo.png');

    $sent = startBrief($this->client, $this->logo);
    $sent->forceFill(['status' => BriefStatus::Submitted])->save();
    $this->delete(route('client.briefs.destroy', $sent))->assertForbidden();
});

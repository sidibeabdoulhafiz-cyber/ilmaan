<?php

use App\Actions\Briefs\SubmitBrief;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\CreateProjectFromBrief;
use App\Actions\Projects\DeliverProject;
use App\Actions\Projects\SendStageForValidation;
use App\Enums\BriefStatus;
use App\Enums\DecisionChannel;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\ProjectDecisionType;
use App\Enums\ProjectStageKey;
use App\Enums\ProjectStatus;
use App\Enums\QuoteStatus;
use App\Enums\StageStatus;
use App\Filament\Pages\ProjectBoard;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Models\Brief;
use App\Models\BriefTemplate;
use App\Models\Entity;
use App\Models\Invoice;
use App\Models\Pack;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\ProjectMessage;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    Storage::fake('local');
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->client = User::factory()->create(['phone' => '+2250700000009']);
    $this->chief = User::where('email', 'chef.designer@ilmaan.test')->firstOrFail();
    $this->designer = User::where('email', 'designer@ilmaan.test')->firstOrFail();
});

function newProject(User $client, array $extra = []): Project
{
    $pack = Pack::where('slug', 'starter')->firstOrFail();

    return app(CreateProject::class)([
        'entity_id' => $pack->entity_id, 'user_id' => $client->id, 'title' => 'Logo Maison Awa', 'pack_id' => $pack->id, ...$extra,
    ])->load('stages');
}

function stageOf(Project $project, ProjectStageKey $key): ProjectStage
{
    return $project->stages()->where('stage', $key->value)->firstOrFail();
}

it('opens a project with the six stages when a brief is submitted, only once, and notifies the chief designer', function () {
    $template = BriefTemplate::where('slug', 'logo')->firstOrFail();
    $brief = Brief::create(['brief_template_id' => $template->id, 'entity_id' => $template->entity_id, 'user_id' => $this->client->id, 'pack_id' => Pack::where('slug', 'starter')->value('id'), 'status' => BriefStatus::Draft]);
    foreach (['company_name' => 'Maison Awa', 'activity' => 'Jus', 'logo_text' => 'Maison Awa', 'has_logo' => 'Non'] as $name => $value) {
        $brief->answers()->create(['brief_question_id' => $template->questions()->where('name', $name)->value('id'), 'value' => $value]);
    }

    app(SubmitBrief::class)($brief);
    app(CreateProjectFromBrief::class)($brief->fresh());

    $project = Project::sole();
    expect($project->brief_id)->toBe($brief->id)
        ->and($project->quote_id)->toBe($brief->fresh()->quote_id)
        ->and($project->revisions_included)->toBe(2)
        ->and($project->stages()->pluck('stage')->map->value->all())->toBe(array_column(ProjectStageKey::cases(), 'value'))
        ->and($project->currentStage()->stage)->toBe(ProjectStageKey::BriefValidated);
    Notification::assertSentTo($this->chief, ProjectMessage::class, fn (ProjectMessage $n) => $n->event === 'created');
});

it('lets the client validate a stage from a signed link without signing in, once', function () {
    $project = newProject($this->client);
    $stage = stageOf($project, ProjectStageKey::Research);
    $url = app(SendStageForValidation::class)($stage, UploadedFile::fake()->image('piste.png', 2400, 1200), null, 'Deux pistes');
    Notification::assertSentTo($this->client, ProjectMessage::class, fn (ProjectMessage $n) => $n->event === 'awaiting_client' && $n->actionUrl === $url);

    $this->get($url)->assertOk()->assertSee('Recherche')->assertSee('Je valide cette étape');
    $this->post($url, ['decision' => 'approved'])->assertRedirect();

    $decision = $project->decisions()->sole();
    expect($decision->channel)->toBe(DecisionChannel::Link)->and($decision->author_name)->toBe($this->client->name)
        ->and($stage->fresh()->status)->toBe(StageStatus::Approved)
        ->and(stageOf($project, ProjectStageKey::CreativeDirections)->status)->toBe(StageStatus::InProgress);
    $this->get($url)->assertOk()->assertSee('Votre réponse pour cette étape est enregistrée');
    $this->post($url, ['decision' => 'approved'])->assertSessionHasErrors('decision');
    expect($project->decisions()->count())->toBe(1);
});

it('refuses a tampered or expired validation link', function () {
    $stage = stageOf(newProject($this->client), ProjectStageKey::Research);
    $url = app(SendStageForValidation::class)($stage, null, 'https://example.com/share');

    $this->get($url.'x')->assertForbidden();
    $this->travel(15)->days();
    $this->get($url)->assertForbidden();
});

it('stores previews as small WebP images on the private disk', function () {
    $stage = stageOf(newProject($this->client), ProjectStageKey::Research);
    app(SendStageForValidation::class)($stage, UploadedFile::fake()->image('big.jpg', 3200, 2400));

    $path = $stage->fresh()->preview_path;
    expect($path)->toEndWith('.webp');
    $size = getimagesizefromstring(Storage::disk('local')->get($path));
    expect(max($size[0], $size[1]))->toBe(1600)->and(Storage::disk('local')->size($path))->toBeLessThanOrEqual(300 * 1024);
});

it('requires a comment to ask for changes and counts the revisions used', function () {
    $project = newProject($this->client);
    $stage = stageOf($project, ProjectStageKey::Research);
    app(SendStageForValidation::class)($stage, null, 'https://example.com/share');
    $this->actingAs($this->client);

    $this->post(route('client.projects.decide', [$project, $stage]), ['decision' => 'changes_requested'])->assertSessionHasErrors('comment');
    $this->post(route('client.projects.decide', [$project, $stage]), ['decision' => 'changes_requested', 'comment' => 'Plus de vert'])
        ->assertRedirect(route('client.projects.show', $project));

    expect($stage->fresh()->status)->toBe(StageStatus::ChangesRequested)->and($project->revisionsUsed())->toBe(1);
    $this->get(route('client.projects.show', $project))->assertOk()->assertSee('Plus de vert')->assertSee('Révisions : 1 / 2 incluses');
});

it('never shows a project to another client, and only the owner decides', function () {
    $project = newProject($this->client);
    $stage = stageOf($project, ProjectStageKey::Research);
    app(SendStageForValidation::class)($stage, null, 'https://example.com/share');

    $this->actingAs(User::factory()->create())->get(route('client.projects.show', $project))->assertForbidden();
    $this->actingAs(User::where('email', 'admin@ilmaan.test')->firstOrFail())
        ->post(route('client.projects.decide', [$project, $stage]), ['decision' => 'approved'])->assertForbidden();
    $this->actingAs($this->client)->get(route('client.projects'))->assertOk()->assertSee('Logo Maison Awa')->assertSee('Votre avis est attendu');
});

it('lets a designer see only the projects assigned to them', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $mine = newProject($this->client, ['designer_id' => $this->designer->id]);
    $other = newProject(User::factory()->create());

    $this->actingAs($this->designer, 'staff');
    livewire(ListProjects::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other]);
    expect($this->designer->can('view', $other))->toBeFalse()
        ->and($this->designer->can('work', $mine))->toBeTrue()
        ->and($this->designer->can('recordDecision', $mine))->toBeFalse();
    livewire(ViewProject::class, ['record' => $other->id])->assertNotFound();
});

it('lets the chief designer assign, record a WhatsApp answer and see the board', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $project = newProject($this->client);
    $this->actingAs($this->chief, 'staff');

    livewire(ViewProject::class, ['record' => $project->id])
        ->callAction('assign', ['designer_id' => $this->designer->id, 'designer_name' => null, 'due_on' => null])
        ->callAction('record_decision', ['decision' => ProjectDecisionType::Approved->value, 'channel' => DecisionChannel::WhatsApp->value, 'comment' => 'OK sur WhatsApp']);

    $decision = $project->decisions()->sole();
    expect($project->fresh()->designer_id)->toBe($this->designer->id)
        ->and($decision->channel)->toBe(DecisionChannel::WhatsApp)
        ->and($decision->recorded_by)->toBe($this->chief->id);
    livewire(ProjectBoard::class)->assertOk()->assertSee($project->number);
});

it('delivers final files that the client downloads only once the balance is paid', function () {
    // Accepted quote of 200 000 FCFA, 50 % deposit paid, balance not invoiced yet (the usual state at delivery).
    $quote = Quote::factory()->withLine(200000)->create(['entity_id' => $this->creative->id, 'user_id' => $this->client->id, 'status' => QuoteStatus::Accepted]);
    Invoice::factory()->create(['entity_id' => $this->creative->id, 'user_id' => $this->client->id, 'quote_id' => $quote->id, 'amount' => 100000, 'status' => InvoiceStatus::Paid]);
    $project = newProject($this->client, ['quote_id' => $quote->id]);
    $project->stages()->where('stage', '!=', ProjectStageKey::Delivery->value)->update(['status' => StageStatus::Approved->value]);

    app(DeliverProject::class)($project->fresh(), UploadedFile::fake()->create('logo-final.zip', 200, 'application/zip'));
    expect($project->fresh()->status)->toBe(ProjectStatus::Delivered)->and($project->fresh()->isPaidUp())->toBeFalse();

    // The balance is invoiced with the delivery.
    $balance = Invoice::query()->where('quote_id', $quote->id)->where('kind', InvoiceKind::Balance->value)->sole();
    expect($balance->amount)->toBe(100000)->and($balance->status)->toBe(InvoiceStatus::Unpaid);

    $this->actingAs($this->client);
    $this->get(route('client.projects.show', $project))->assertSee('dès le règlement du solde');
    $this->get(route('client.projects.download', $project))->assertForbidden();

    $balance->update(['status' => InvoiceStatus::Paid]);
    $this->get(route('client.projects.download', $project))->assertOk()->assertDownload();
});

it('refuses delivery before every stage is validated', function () {
    expect(fn () => app(DeliverProject::class)(newProject($this->client), null, 'https://example.com/files'))
        ->toThrow(ValidationException::class);
});

it('reminds the client after three days, once per period, then purges previews after delivery', function () {
    $project = newProject($this->client);
    $stage = stageOf($project, ProjectStageKey::Research);
    app(SendStageForValidation::class)($stage, UploadedFile::fake()->image('a.png'));
    Notification::fake();

    $this->travel(2)->days();
    $this->artisan('projects:remind')->assertSuccessful();
    Notification::assertNothingSent();
    $this->travel(2)->days();
    $this->artisan('projects:remind');
    $this->artisan('projects:remind');
    Notification::assertSentToTimes($this->client, ProjectMessage::class, 1);

    $path = $stage->fresh()->preview_path;
    $project->update(['status' => ProjectStatus::Delivered, 'delivered_at' => now()]);
    $this->travel(31)->days();
    $this->artisan('projects:purge-previews')->assertSuccessful();
    Storage::disk('local')->assertMissing($path);
    expect($stage->fresh()->preview_path)->toBeNull();
});

it('sends client messages to the team and team messages to the client', function () {
    $project = newProject($this->client, ['designer_id' => $this->designer->id]);
    $this->actingAs($this->client)->post(route('client.projects.comment', $project), ['body' => 'Une question'])->assertRedirect();

    Notification::assertSentTo($this->designer, ProjectMessage::class, fn (ProjectMessage $n) => $n->event === 'comment');
    expect($project->comments()->sole()->from_team)->toBeFalse();
});

it('puts the stage to review first on the client dashboard', function () {
    $stage = stageOf(newProject($this->client), ProjectStageKey::Research);
    app(SendStageForValidation::class)($stage, null, 'https://example.com/share');

    $this->actingAs($this->client)->get('/espace')->assertOk()->assertSee('Valider l’étape « Recherche »', false);
});

it('validates the brief once, from the project page, and never sends that step to the client', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $logo = BriefTemplate::where('slug', 'logo')->firstOrFail();
    $brief = Brief::create(['entity_id' => $logo->entity_id, 'user_id' => $this->client->id, 'brief_template_id' => $logo->id, 'status' => BriefStatus::Submitted, 'submitted_at' => now()]);
    $project = app(CreateProjectFromBrief::class)($brief);
    $this->actingAs($this->chief, 'staff');

    livewire(ViewProject::class, ['record' => $project->id])
        ->assertActionHidden('send_stage')
        ->assertActionHidden('record_decision')
        ->callAction('complete_stage');

    expect($brief->fresh()->status)->toBe(BriefStatus::Validated)
        ->and($project->fresh()->currentStage()->stage)->toBe(ProjectStageKey::Research);
});

it('starts a project opened without a brief at research', function () {
    expect(newProject($this->client)->currentStage()->stage)->toBe(ProjectStageKey::Research);
});

it('reminds the client before deleting delivered files after the delay set in the admin, and keeps external links', function () {
    $project = newProject($this->client);
    Storage::disk('local')->put('project-deliveries/'.$project->id.'/logo.zip', 'zip');
    $project->forceFill(['delivery_path' => 'project-deliveries/'.$project->id.'/logo.zip', 'delivered_at' => now()->subDays(85), 'status' => ProjectStatus::Delivered])->save();
    $linked = newProject($this->client);
    $linked->forceFill(['delivery_url' => 'https://example.com/files', 'delivered_at' => now()->subDays(400), 'status' => ProjectStatus::Delivered])->save();

    // Proposed defaults: 90 days, reminder 7 days before.
    $this->artisan('projects:purge-deliveries')->assertSuccessful();
    Notification::assertSentTo($this->client, ProjectMessage::class, fn (ProjectMessage $n) => $n->event === 'delivery_reminder');
    Storage::disk('local')->assertExists($project->fresh()->delivery_path);

    $this->travel(6)->days();
    $this->artisan('projects:purge-deliveries')->assertSuccessful();
    expect($project->fresh()->delivery_path)->toBeNull()
        ->and($linked->fresh()->delivery_url)->toBe('https://example.com/files');
    Storage::disk('local')->assertMissing('project-deliveries/'.$project->id.'/logo.zip');
});

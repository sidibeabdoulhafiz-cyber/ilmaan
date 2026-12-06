<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BranchOverview;
use App\Filament\Widgets\LatestFeedback;
use App\Filament\Widgets\SatisfactionOverview;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Entity;
use App\Models\Evaluation;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\DashboardScope;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->creative = Entity::where('slug', 'creative')->firstOrFail();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
});

function dashboardUser(string $email): User
{
    $user = User::where('email', $email)->firstOrFail();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    test()->actingAs($user, 'staff');

    return $user;
}

function feedback(Entity $entity, int $rating, ?string $comment = null, bool $recommend = true): Evaluation
{
    $session = CourseSession::factory()->for(Course::factory()->create(['entity_id' => $entity->id]))->create();
    $enrollment = Enrollment::factory()->confirmed()->create(['course_session_id' => $session->id, 'attended_at' => now()]);

    return Evaluation::create(['enrollment_id' => $enrollment->id, 'rating' => $rating, 'would_recommend' => $recommend, 'comment' => $comment]);
}

function paid(Entity $entity, int $amount, int $daysAgo = 1): void
{
    $invoice = Invoice::factory()->create(['entity_id' => $entity->id, 'amount' => $amount, 'status' => InvoiceStatus::Paid]);
    Payment::factory()->create(['invoice_id' => $invoice->id, 'amount' => $amount, 'status' => PaymentStatus::Success, 'verified_at' => now()->subDays($daysAgo)]);
}

it('shows revenue and what is left to collect for the chosen branch and period', function () {
    dashboardUser('admin@ilmaan.test');
    paid($this->creative, 150000);
    paid($this->creative, 50000, 40);
    paid($this->academy, 90000);
    Invoice::factory()->create(['entity_id' => $this->creative->id, 'amount' => 80000, 'credit_used' => 5000, 'status' => InvoiceStatus::Unpaid]);

    $this->get(Dashboard::getUrl())->assertOk()->assertSee('Branche');
    livewire(BranchOverview::class, ['pageFilters' => ['entity' => $this->creative->id, 'period' => 30]])
        ->assertSee(Money::fcfa(150000))->assertDontSee(Money::fcfa(240000))->assertSee(Money::fcfa(75000))->assertSee('+200 %');
    livewire(BranchOverview::class, ['pageFilters' => ['period' => 30]])->assertSee(Money::fcfa(240000));
    livewire(BranchOverview::class, ['pageFilters' => ['entity' => $this->creative->id, 'period' => 90]])->assertSee(Money::fcfa(200000));
});

it('keeps a branch manager on their own branches, whatever the filter says', function () {
    dashboardUser('creative@ilmaan.test');
    paid($this->creative, 150000);
    paid($this->academy, 90000);

    expect(array_keys(DashboardScope::entityOptions()))->toBe([$this->creative->id]);
    livewire(BranchOverview::class, ['pageFilters' => ['entity' => $this->academy->id]])->assertSee(Money::fcfa(150000))->assertDontSee(Money::fcfa(90000));
    expect(SatisfactionOverview::canView())->toBeFalse();
});

it('sums up the satisfaction forms and lists the comments, lowest marks on request', function () {
    dashboardUser('academy@ilmaan.test');
    feedback($this->academy, 5, 'Formateur très clair.');
    feedback($this->academy, 4, null, false);
    $low = feedback($this->academy, 2, 'Salle trop petite.');
    Evaluation::query()->whereKey($low->id)->update(['created_at' => now()->subDays(3)]);
    $old = feedback($this->academy, 1, 'Ancienne remarque.');
    Evaluation::query()->whereKey($old->id)->update(['created_at' => now()->subDays(60)]);

    livewire(SatisfactionOverview::class, ['pageFilters' => ['period' => 30]])
        ->assertSee('3,7 / 5')->assertSee('67 %')->assertSee('5 ★ 1 · 4 ★ 1 · 3 ★ 0 · 2 ★ 1 · 1 ★ 0');
    livewire(LatestFeedback::class, ['pageFilters' => ['period' => 30]])
        ->assertSee('Formateur très clair.')->assertSee('Salle trop petite.')->assertDontSee('Ancienne remarque.')
        ->filterTable('low')->assertDontSee('Formateur très clair.')->assertSee('Salle trop petite.');
});

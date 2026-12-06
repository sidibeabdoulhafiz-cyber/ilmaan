<?php

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Filament\Resources\CourseSessions\Pages\EditCourseSession;
use App\Filament\Resources\CourseSessions\Pages\ListCourseSessions;
use App\Filament\Resources\CourseSessions\Pages\ViewCourseSession;
use App\Filament\Resources\CourseSessions\RelationManagers\EnrollmentsRelationManager;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Entity;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\CertificateIssued;
use App\Notifications\EnrollmentConfirmed;
use App\Notifications\EvaluationRequested;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $this->academy = Entity::where('slug', 'academy')->firstOrFail();
    $this->course = Course::factory()->create(['entity_id' => $this->academy->id, 'title' => 'IA pour les entrepreneurs', 'slug' => 'ia-entrepreneurs', 'price' => 75000]);
    $this->trainer = User::where('email', 'formateur@ilmaan.test')->firstOrFail();
    $this->session = CourseSession::factory()->create(['course_id' => $this->course->id, 'capacity' => 3, 'trainer_id' => $this->trainer->id]);
    $this->client = User::factory()->create(['name' => 'Awa Koné']);
});

it('sells a course and follows it to the certificate', function () {
    // The catalogue and the course page show the open session.
    $this->get('/academy')->assertOk()->assertSee('IA pour les entrepreneurs')->assertSee(route('client.academy.enroll', $this->session), false);
    $this->get('/academy/formations/ia-entrepreneurs')->assertOk()->assertSee('"@type":"Course"', false)->assertSee('Je m’inscris');

    // An organisation books two seats: one invoice for both.
    $this->actingAs($this->client)->get(route('client.academy.enroll', $this->session))->assertOk();
    $this->post(route('client.academy.enroll.store', $this->session), ['seats' => 2, 'organization' => 'Coopérative Akwaba']);
    $enrollment = Enrollment::sole();
    expect($enrollment->status)->toBe(EnrollmentStatus::Pending)->and($enrollment->invoice->amount)->toBe(150000);
    $this->get(route('client.academy'))->assertSee('Payer')->assertDontSee('visio.example.test');

    // The seat is confirmed only by the verified payment.
    $this->post(route('client.invoices.pay', $enrollment->invoice));
    $payment = Payment::sole();
    $this->post(route('fake-checkout.complete', $payment->provider_session_id), ['outcome' => 'success']);
    expect($enrollment->fresh()->status)->toBe(EnrollmentStatus::Confirmed);
    Notification::assertSentTo($this->client, EnrollmentConfirmed::class);
    $this->get(route('client.academy'))->assertSee('visio.example.test');

    // Materials handed out by the trainer reach confirmed participants.
    Storage::fake('local');
    Storage::disk('local')->put('academy-materials/abcd1234-support.pdf', '%PDF');
    $this->session->update(['materials' => ['academy-materials/abcd1234-support.pdf']]);
    $this->get(route('client.academy'))->assertSee('support.pdf');
    $this->get(route('client.academy.material', [$enrollment, 0]))->assertOk();

    // At the end the session closes and the satisfaction form is sent, then answered.
    $this->travelTo($this->session->ends_at->copy()->addMinute());
    $this->artisan('academy:close-sessions')->assertSuccessful();
    expect($this->session->fresh()->status)->toBe(SessionStatus::Completed);
    Notification::assertSentTo($this->client, EvaluationRequested::class);
    $this->post(route('client.academy.evaluate', $enrollment), ['rating' => 5, 'would_recommend' => 1, 'comment' => 'Très concret.'])
        ->assertRedirect(route('client.academy'));

    // The trainer marks attendance; the manager issues the certificates.
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($this->trainer, 'staff');
    livewire(EnrollmentsRelationManager::class, ['ownerRecord' => $this->session, 'pageClass' => ViewCourseSession::class])
        ->assertSee('Satisfaction : 5,0 / 5')
        ->call('updateTableColumnState', 'present', (string) $enrollment->id, true);
    expect($enrollment->fresh()->attended_at)->not->toBeNull();

    $this->actingAs(User::where('email', 'academy@ilmaan.test')->firstOrFail(), 'staff');
    livewire(ViewCourseSession::class, ['record' => $this->session->id])->callAction('certificates');
    $certificate = Certificate::sole();
    Notification::assertSentTo($this->client, CertificateIssued::class);

    $this->actingAs($this->client)->get(route('client.academy.certificate', $enrollment))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('certificates.verify', $certificate->verification_code))->assertOk()->assertSee('Awa Koné')->assertSee('Ce certificat est authentique.');
});

it('keeps the link, materials and certificate to the participant', function () {
    $enrollment = Enrollment::factory()->confirmed()->create(['course_session_id' => $this->session->id, 'user_id' => $this->client->id]);
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('client.academy'))->assertDontSee('IA pour les entrepreneurs');
    $this->get(route('client.academy.material', [$enrollment, 0]))->assertForbidden();
    $this->get(route('client.academy.certificate', $enrollment))->assertForbidden();
    $this->post(route('client.academy.evaluate', $enrollment), ['rating' => 1])->assertForbidden();
    $this->get(route('certificates.verify', 'ABCDEFGHIJKL'))->assertOk()->assertSee('Aucun certificat');
});

it('refuses more seats than are left, and closed or unpublished courses', function () {
    $this->actingAs($this->client)->post(route('client.academy.enroll.store', $this->session), ['seats' => 4, 'organization' => 'Groupe'])
        ->assertSessionHasErrors(['seats' => 'Il reste 3 places.']);

    $this->session->update(['status' => SessionStatus::Cancelled]);
    $this->post(route('client.academy.enroll.store', $this->session), ['seats' => 1])->assertSessionHasErrors('seats');

    $this->course->update(['is_published' => false]);
    $this->get('/academy/formations/ia-entrepreneurs')->assertNotFound();
    $this->get(route('client.academy.enroll', $this->session))->assertNotFound();
    expect(Enrollment::count())->toBe(0);
});

it('confirms a free session at once and books a person only once', function () {
    $this->session->update(['price' => 0]);

    $this->actingAs($this->client)->post(route('client.academy.enroll.store', $this->session), ['seats' => 1])->assertRedirect(route('client.academy'));
    $this->post(route('client.academy.enroll.store', $this->session), ['seats' => 1]);

    expect(Enrollment::sole())->status->toBe(EnrollmentStatus::Confirmed)->invoice_id->toBeNull();
    Notification::assertSentToTimes($this->client, EnrollmentConfirmed::class, 1);
});

it('shows a trainer only the sessions assigned to them', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $otherSession = CourseSession::factory()->create(['course_id' => $this->course->id]);

    $this->actingAs($this->trainer, 'staff');
    livewire(ListCourseSessions::class)->assertCanSeeTableRecords([$this->session])->assertCanNotSeeTableRecords([$otherSession]);
    livewire(ViewCourseSession::class, ['record' => $otherSession->id])->assertNotFound(); // outside their list
    livewire(EditCourseSession::class, ['record' => $this->session->id])->assertForbidden(); // attendance yes, settings no
});

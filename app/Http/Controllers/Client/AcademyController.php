<?php

namespace App\Http\Controllers\Client;

use App\Actions\Academy\EnrollInSession;
use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The participant space (CDC 9.3): sessions, video link, materials, satisfaction form and certificate. */
class AcademyController extends Controller
{
    public function index(Request $request): View
    {
        $enrollments = Enrollment::query()->where('user_id', $this->user($request)->id)
            ->with('session.course.entity', 'session.trainer', 'invoice', 'evaluation', 'certificate')
            ->latest()->get();

        return view('client.academy.index', ['enrollments' => $enrollments]);
    }

    public function create(CourseSession $session): View
    {
        $session->load('course.entity');
        abort_unless($session->course->is_published, 404);

        return view('client.academy.enroll', ['session' => $session]);
    }

    public function store(Request $request, CourseSession $session, EnrollInSession $enroll): RedirectResponse
    {
        $session->load('course');
        abort_unless($session->course->is_published, 404);
        $data = $request->validate([
            'seats' => ['required', 'integer', 'min:1', 'max:50'],
            'organization' => ['nullable', 'string', 'max:120', 'required_unless:seats,1'],
        ], ['organization.required_unless' => 'Indiquez l’organisation pour une inscription de plusieurs personnes.']);

        $enrollment = $enroll($this->user($request), $session, (int) $data['seats'], $data['organization'] ?? null);

        $redirect = $enrollment->invoice !== null && ! $enrollment->invoice->isPaid()
            ? redirect()->route('client.invoices.show', $enrollment->invoice)
            : redirect()->route('client.academy');

        return $redirect->with('push_offer', true); // CDC 13: notifications are offered after a useful action
    }

    public function evaluate(Request $request, Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('evaluate', $enrollment);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'would_recommend' => ['nullable', 'boolean'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        Evaluation::query()->updateOrCreate(['enrollment_id' => $enrollment->id], $data);

        return redirect()->route('client.academy')->with('status', __('academy.evaluated'));
    }

    public function material(Enrollment $enrollment, int $index): Response
    {
        Gate::authorize('attend', $enrollment);
        $path = $enrollment->session->materials[$index] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function certificate(Enrollment $enrollment): Response
    {
        Gate::authorize('attend', $enrollment);
        $certificate = $enrollment->certificate;
        abort_if($certificate === null, 404);
        $enrollment->load('participant', 'session.course.entity', 'session.trainer');

        $qr = (new Writer(new ImageRenderer(new RendererStyle(160, 1), new SvgImageBackEnd)))->writeString($certificate->verificationUrl());

        return Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'enrollment' => $enrollment,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($qr),
        ])->setPaper('a4', 'landscape')->download('certificat-'.$certificate->number.'.pdf');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

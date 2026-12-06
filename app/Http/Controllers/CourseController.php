<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Entity;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CDC 9.3: a course of the catalogue with its upcoming sessions; public check of a certificate. */
class CourseController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request, string $entitySlug, string $courseSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $course = Course::query()->published()->where('entity_id', $entity->id)->where('slug', $courseSlug)
            ->with(['upcomingSessions.trainer', 'entity'])->firstOrFail();

        return view('public.course', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'course' => $course,
        ]);
    }

    public function verify(Request $request, string $code): View
    {
        $certificate = Certificate::query()->where('verification_code', strtoupper($code))
            ->with('enrollment.participant', 'enrollment.session.course.entity')->first();
        $entity = $certificate?->enrollment->session->course->entity ?? $this->current->portal();

        return view('public.certificate', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'certificate' => $certificate,
        ]);
    }
}

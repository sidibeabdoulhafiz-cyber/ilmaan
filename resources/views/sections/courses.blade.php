@php
    use App\Support\Money;
    $sessions = $courses->flatMap->upcomingSessions->sortBy('starts_at')->take(6);
@endphp
<section id="formations" class="section container-page scroll-mt-20" aria-labelledby="courses-title">
    @include('sections.heading', ['id' => 'courses-title', 'label' => $settings->text('courses.label'), 'title' => $settings->text('courses.title')])
    <ol class="mt-14 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($courses as $i => $course)
            <li class="reveal group pack-col">
                @include('partials.offer-cover', ['offer' => $course])
                <div class="flex items-center justify-between gap-2">
                    <span class="index text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    @if ($course->about_ai)<span class="ai-badge">{{ $settings->text('courses.ai_badge') }}</span>@endif
                </div>
                <h3 class="text-2xl font-bold tracking-tight"><a href="{{ $course->publicUrl() }}" class="stretched">{{ $course->title }}</a></h3>
                @if ($course->tagline)<p class="text-muted">{{ $course->tagline }}</p>@endif
                <p class="text-lg font-semibold tabular-nums">{{ $course->price ? Money::fcfa($course->price) : $settings->text('courses.on_request') }}</p>
                <dl class="mt-auto grid gap-2 border-t border-line pt-4 text-sm">
                    @if ($course->duration_label)<div class="flex justify-between gap-2"><dt class="text-muted">{{ $settings->text('courses.duration') }}</dt><dd class="font-medium">{{ $course->duration_label }}</dd></div>@endif
                    @if ($next = $course->upcomingSessions->first())<div class="flex justify-between gap-2"><dt class="text-muted">{{ $settings->text('courses.sessions_title') }}</dt><dd class="text-right font-medium">{{ $next->starts_at->copy()->setTimezone($next->timezone)->locale('fr')->translatedFormat('j F Y') }}</dd></div>@endif
                </dl>
            </li>
        @endforeach
    </ol>
</section>

<section id="sessions" class="section container-page scroll-mt-20" aria-labelledby="sessions-title">
    @include('sections.heading', ['id' => 'sessions-title', 'label' => $settings->text('courses.sessions_label'), 'title' => $settings->text('courses.sessions_title')])
    @if ($sessions->isNotEmpty())
        <ul class="mt-10 border-b border-line">
            @foreach ($sessions as $session)
                @php $course = $courses->firstWhere('id', $session->course_id); @endphp
                <li class="grid gap-2 border-t border-line py-5 sm:grid-cols-12 sm:items-center">
                    <p class="font-semibold sm:col-span-4"><a href="{{ $course->publicUrl() }}" class="link">{{ $course->title }}</a></p>
                    <p class="text-muted sm:col-span-5">{{ $session->when() }} · {{ $session->mode->label() }}</p>
                    <p class="sm:col-span-3 sm:text-right">
                        @if ($session->isOpen())
                            <a href="{{ route('client.academy.enroll', $session) }}" class="btn btn-outline btn-sm">{{ $settings->text('courses.enroll') }}</a>
                        @elseif ($session->seatsLeft() === 0)
                            <span class="status status-neutral">{{ $settings->text('courses.full') }}</span>
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-8 text-muted">{{ $settings->text('courses.no_session') }}</p>
    @endif
</section>

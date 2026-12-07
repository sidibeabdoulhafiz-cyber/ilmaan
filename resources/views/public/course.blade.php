@php
    use App\Support\Money;
    $description = $course->seo_description ?: ($course->tagline ?: 'Formation '.$course->title.' — '.$entity->name.'.');
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $course->title,
        'description' => $description,
        'provider' => ['@type' => 'Organization', 'name' => $entity->name, 'url' => url($entity->publicPath())],
    ];
    $instances = $course->upcomingSessions->map(fn ($s) => array_filter([
        '@type' => 'CourseInstance',
        'courseMode' => $s->mode === \App\Enums\SessionMode::Online ? 'online' : 'onsite',
        'startDate' => $s->starts_at->toIso8601String(),
        'endDate' => $s->ends_at->toIso8601String(),
        'location' => $s->location,
    ]))->values()->all();
    if ($instances) {
        $data['hasCourseInstance'] = $instances;
    }
    if ($course->coverUrl()) {
        $data['image'] = \App\Support\StructuredData::absolute($course->coverUrl(2000));
    }
    if ($course->price) {
        $data['offers'] = ['@type' => 'Offer', 'price' => (string) $course->price, 'priceCurrency' => 'XOF', 'category' => 'Paid'];
    }
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$course->seo_title ?: $course->title.' — '.$entity->name" :description="$description" :canonical="$course->publicUrl()" :image="$course->coverUrl(1200)"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$settings->text('courses.title'), url($entity->slug.'#formations')], [$course->title, $course->publicUrl()]]">
    <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section @class(['hero', 'hero--photo' => $course->coverUrl(), 'hero--aurora' => ! $course->coverUrl()]) aria-labelledby="course-title">
        @if ($course->coverUrl())@include('partials.hero-photo', ['model' => $course])@endif
        <div class="container-page grid w-full gap-10 pt-14 pb-16 md:pt-20 md:pb-24 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <nav aria-label="Fil d’Ariane" class="rise flex flex-wrap items-center gap-2 text-sm text-white/60">
                    <a href="{{ url($entity->publicPath()) }}" class="tap hover:text-white">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                    <a href="{{ url($entity->slug.'#formations') }}" class="tap hover:text-white">{{ $settings->text('courses.title') }}</a>
                </nav>
                @if ($course->about_ai)<p class="rise mt-6"><span class="ai-badge ai-badge--dark">{{ $settings->text('courses.ai_badge') }}</span></p>@endif
                <h1 id="course-title" @class(['hero-title rise rise-1', 'mt-6' => ! $course->about_ai, 'mt-4' => $course->about_ai])>{{ $course->title }}</h1>
                @if ($course->tagline)<p class="rise rise-2 mt-5 max-w-2xl text-xl text-white/75">{{ $course->tagline }}</p>@endif
            </div>
            <div class="rise rise-3 lg:col-span-4">
                <p class="text-3xl font-bold tabular-nums">{{ $course->price ? Money::fcfa($course->price) : $settings->text('courses.on_request') }}</p>
                @if ($course->price)<p class="text-sm text-white/60">{{ $settings->text('courses.per_seat') }}</p>@endif
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if ($open = $course->upcomingSessions->first(fn ($s) => $s->isOpen()))
                        <a href="#sessions" class="btn btn-inverse btn-lg w-full sm:w-auto">{{ $settings->text('courses.enroll') }}<x-ui.icon name="arrow" class="nudge" /></a>
                    @endif
                    <x-ui.share :url="$course->publicUrl()" :title="$course->title.' — '.$entity->name" :text="$description" tone="dark" />
                </div>
            </div>
        </div>
    </section>

    <section class="section container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @if ($course->description)<p class="text-xl leading-relaxed whitespace-pre-line text-ink-soft">{{ $course->description }}</p>@endif
            @if ($course->outcomes)
                <h2 class="mt-10 text-2xl font-bold tracking-tight">{{ $settings->text('courses.outcomes') }}</h2>
                <ul class="mt-6 grid gap-3">
                    @foreach ($course->outcomes as $outcome)<li class="flex gap-3 border-t border-line pt-3"><x-ui.icon name="check" class="mt-1 size-5 shrink-0 text-accent-text" />{{ $outcome }}</li>@endforeach
                </ul>
            @endif
        </div>
        <dl class="grid content-start gap-0 lg:col-span-4 lg:col-start-9">
            @if ($course->duration_label)<div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $settings->text('courses.duration') }}</dt><dd class="text-right font-semibold">{{ $course->duration_label }}</dd></div>@endif
            @if ($course->audience)<div class="grid gap-1 border-t border-line py-4"><dt class="text-muted">{{ $settings->text('courses.audience') }}</dt><dd class="font-semibold">{{ $course->audience }}</dd></div>@endif
        </dl>
    </section>

    <section id="sessions" class="section container-page scroll-mt-20" aria-labelledby="sessions-title">
        @include('sections.heading', ['id' => 'sessions-title', 'label' => $settings->text('courses.sessions_label'), 'title' => $settings->text('courses.sessions_title')])
        @if ($course->upcomingSessions->isNotEmpty())
            <ul class="mt-10 border-b border-line">
                @foreach ($course->upcomingSessions as $session)
                    @php $left = $session->seatsLeft(); @endphp
                    <li class="grid gap-3 border-t border-line py-5 sm:grid-cols-12 sm:items-center">
                        <div class="sm:col-span-8">
                            <p class="font-semibold">{{ $session->when() }}</p>
                            <p class="text-sm text-muted">{{ $session->mode->label() }}@if ($session->location) · {{ $session->location }}@endif @if ($session->trainer) · {{ $session->trainer->name }}@endif</p>
                            @if ($session->seatPrice() !== null && $session->price !== null && $session->price !== $course->price)<p class="text-sm font-medium tabular-nums">{{ Money::fcfa($session->price) }} {{ $settings->text('courses.per_seat') }}</p>@endif
                            @if ($left !== null && $left > 0 && $left <= 5)<p class="text-sm text-accent-text">{{ $settings->text('courses.seats_left') }} {{ $left }}</p>@endif
                        </div>
                        <p class="sm:col-span-4 sm:text-right">
                            @if ($session->isOpen())
                                <a href="{{ route('client.academy.enroll', $session) }}" class="btn btn-primary w-full sm:w-auto">{{ $settings->text('courses.enroll') }}<x-ui.icon name="arrow" class="nudge" /></a>
                            @elseif ($left === 0)
                                <span class="status status-neutral">{{ $settings->text('courses.full') }}</span>
                            @else
                                <a href="#contact" class="btn btn-outline w-full sm:w-auto">{{ $settings->text('courses.contact') }}</a>
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-8 text-muted">{{ $settings->text('courses.no_session') }}</p>
        @endif
    </section>
    @include('partials.logo-band')
    @include('sections.contact')
</x-layouts.public>

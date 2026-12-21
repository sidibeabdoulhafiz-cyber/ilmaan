@php
    // Same rule as the contact section: without its own form, an entity uses the group's.
    $contactForm = \App\Models\Form::query()->active()->where('entity_id', $entity->id)->orderBy('id')->first()
        ?? \App\Models\Form::query()->active()->where('entity_id', $portal?->id)->orderBy('id')->first();
@endphp
<section id="formations" class="section container-page scroll-mt-20" aria-labelledby="courses-title">
    <span id="sessions"></span>
    @include('sections.heading', ['id' => 'courses-title', 'label' => $settings->text('courses.label'), 'title' => $settings->text('courses.title')])
    <div class="empty-state mt-10">
        <p class="text-lg text-ink-soft">{{ $settings->text('courses.empty') }}</p>
        @if ($contactForm)<a href="{{ $contactForm->publicUrl() }}" class="btn btn-primary mt-2">{{ $contactForm->name }}<x-ui.icon name="arrow" class="nudge" /></a>@endif
    </div>
</section>

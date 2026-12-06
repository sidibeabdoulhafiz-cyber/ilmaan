<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="__('academy.certificate_title').' — '.$entity->name" :description="__('academy.certificate_title')" robots="noindex">
    <section class="section container-page max-w-2xl" aria-labelledby="certificate-title">
        <p class="eyebrow">{{ $entity->name }}</p>
        <h1 id="certificate-title" class="section-title mt-4">{{ __('academy.certificate_title') }}</h1>
        @if ($certificate)
            @php $enrollment = $certificate->enrollment; @endphp
            <p class="alert alert-success mt-8" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ __('academy.certificate_valid') }}</p>
            <dl class="mt-6 grid gap-0">
                <div class="flex justify-between gap-3 border-t border-line py-4"><dt class="text-muted">{{ __('academy.certificate_holder') }}</dt><dd class="text-right font-semibold">{{ $enrollment->participant->name }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-line py-4"><dt class="text-muted">{{ __('academy.certificate_course') }}</dt><dd class="text-right font-semibold">{{ $enrollment->session->course->title }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-line py-4"><dt class="text-muted">{{ __('academy.certificate_date') }}</dt><dd class="text-right font-semibold">{{ $enrollment->session->starts_at->copy()->setTimezone($enrollment->session->timezone)->locale('fr')->translatedFormat('j F Y') }}</dd></div>
                <div class="flex justify-between gap-3 border-y border-line py-4"><dt class="text-muted">{{ __('academy.certificate_number') }}</dt><dd class="font-semibold tabular-nums">{{ $certificate->number }}</dd></div>
            </dl>
        @else
            <p class="alert alert-danger mt-8" role="status">{{ __('academy.certificate_unknown') }}</p>
        @endif
    </section>
</x-layouts.public>

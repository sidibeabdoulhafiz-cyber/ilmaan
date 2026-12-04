@php $s = (array) $settings->get('services', []); @endphp
<section id="services" class="scroll-mt-20 bg-surface-alt" aria-labelledby="services-title">
    <div class="container-page py-14">
        @include('sections.heading', ['id' => 'services-title', 'label' => $s['label'] ?? null, 'title' => $s['title'] ?? '', 'accent' => $s['title_accent'] ?? null])
        <ul class="mt-8 grid gap-x-8 sm:grid-cols-2">
            @foreach ((array) ($s['items'] ?? []) as $item)
                <li class="service-row">
                    <h3 class="text-lg font-bold text-primary">{{ $item['title'] ?? '' }}</h3>
                    <p class="mt-1 text-muted">{{ $item['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

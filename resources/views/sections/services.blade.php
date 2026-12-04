@php $s = (array) $settings->get('services', []); @endphp
<section id="services" class="scroll-mt-20 bg-surface-alt" aria-labelledby="services-title">
    <div class="section container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <div class="lg:sticky lg:top-28">
                @include('sections.heading', ['id' => 'services-title', 'label' => $s['label'] ?? null, 'title' => $s['title'] ?? '', 'accent' => $s['title_accent'] ?? null])
            </div>
        </div>
        <ol class="grid gap-x-10 sm:grid-cols-2 lg:col-span-8">
            @foreach ((array) ($s['items'] ?? []) as $i => $item)
                <li class="service-row reveal">
                    <span class="index pt-0.5 text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <h3 class="text-lg font-semibold tracking-tight">{{ $item['title'] ?? '' }}</h3>
                        <p class="mt-1.5 text-[0.95rem] text-muted">{{ $item['text'] ?? '' }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="section container-page" aria-labelledby="block-{{ $index }}">
    @include('sections.heading', ['id' => 'block-'.$index, 'label' => null, 'title' => $data['title'] ?? '', 'lead' => $data['lead'] ?? null])
    <ol class="mt-12 grid gap-x-10 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ((array) ($data['items'] ?? []) as $i => $item)
            <li class="service-row reveal">
                <span class="index text-sm">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                <div>
                    <h3 class="text-lg font-semibold">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))<p class="mt-2 text-muted">{{ $item['text'] }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
</section>

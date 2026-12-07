<section class="bg-night text-white" @if (filled($data['title'] ?? null)) aria-labelledby="block-{{ $index }}" @endif>
    <div class="section container-page">
        @if (filled($data['title'] ?? null))<h2 id="block-{{ $index }}" class="section-title text-white">{{ $data['title'] }}</h2>@endif
        <dl @class(['grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-4', 'mt-12' => filled($data['title'] ?? null)])>
            @foreach ((array) ($data['items'] ?? []) as $item)
                <div class="reveal flex flex-col border-l border-white/15 pl-5">
                    <dt class="order-2 mt-2 text-sm text-white/65">{{ $item['label'] ?? '' }}</dt>
                    <dd class="text-4xl font-extrabold tracking-tight tabular-nums sm:text-5xl">{{ $item['value'] ?? '' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

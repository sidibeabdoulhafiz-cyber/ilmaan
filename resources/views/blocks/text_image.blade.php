@php $image = filled($data['image'] ?? null) ? \Illuminate\Support\Facades\Storage::disk('site')->url($data['image']) : null; @endphp
<section class="section container-page" @if (filled($data['title'] ?? null)) aria-labelledby="block-{{ $index }}" @endif>
    <div @class(['grid gap-10 lg:grid-cols-12 lg:items-center', 'lg:[&>figure]:order-first' => ($data['image_side'] ?? 'right') === 'left'])>
        <div @class(['reveal', 'lg:col-span-6' => $image, 'lg:col-span-8' => ! $image])>
            @if (filled($data['title'] ?? null))<h2 id="block-{{ $index }}" class="section-title">{{ $data['title'] }}</h2>@endif
            @if (filled($data['text'] ?? null))
                <div @class(['grid gap-4 text-lg leading-relaxed text-ink-soft', 'mt-6' => filled($data['title'] ?? null)])>
                    @foreach (preg_split('/\R{2,}/', trim($data['text'])) as $paragraph)<p class="whitespace-pre-line">{{ $paragraph }}</p>@endforeach
                </div>
            @endif
            @if (filled($data['button_label'] ?? null) && filled($data['button_url'] ?? null))
                <p class="mt-8"><a href="{{ $data['button_url'] }}" class="btn btn-primary">{{ $data['button_label'] }}<x-ui.icon name="arrow" class="nudge" /></a></p>
            @endif
        </div>
        @if ($image)
            <figure class="reveal overflow-hidden rounded-[var(--ilm-radius-lg)] bg-surface-alt lg:col-span-6">
                <img src="{{ $image }}" alt="{{ $data['image_alt'] ?? '' }}" class="h-auto w-full" loading="lazy" decoding="async">
            </figure>
        @endif
    </div>
</section>

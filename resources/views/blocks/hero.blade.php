@php $image = filled($data['image'] ?? null) ? \Illuminate\Support\Facades\Storage::disk('site')->url($data['image']) : null; @endphp
<section @class(['hero', 'hero--photo' => $image, 'hero--aurora' => ! $image]) aria-labelledby="block-{{ $index }}">
    @if ($image)
        <div class="hero-photo"><img src="{{ $image }}" alt="{{ $data['image_alt'] ?? '' }}" @if ($isFirst) fetchpriority="high" @else loading="lazy" @endif decoding="async"></div>
    @endif
    <div class="container-page w-full pt-16 pb-20 md:pt-24 md:pb-28">
        <div class="max-w-3xl">
            @if ($isFirst)<p class="eyebrow rise text-white/70">{{ $entity->name }}</p>@endif
            <{{ $isFirst ? 'h1' : 'h2' }} id="block-{{ $index }}" class="hero-title rise rise-1 mt-6">{{ $data['title'] ?? '' }}</{{ $isFirst ? 'h1' : 'h2' }}>
            @if (filled($data['text'] ?? null))<p class="rise rise-2 mt-6 max-w-2xl text-lg leading-relaxed text-white/75 sm:text-xl">{{ $data['text'] }}</p>@endif
            @if (filled($data['button_label'] ?? null) && filled($data['button_url'] ?? null))
                <p class="rise rise-3 mt-10"><a href="{{ $data['button_url'] }}" class="btn btn-inverse btn-lg">{{ $data['button_label'] }}<x-ui.icon name="arrow" class="nudge" /></a></p>
            @endif
        </div>
    </div>
</section>

@php $tone = in_array($data['tone'] ?? 'dark', ['dark', 'accent', 'light'], true) ? $data['tone'] : 'dark'; @endphp
<section class="section container-page" aria-labelledby="block-{{ $index }}">
    <div class="cta-block cta-block--{{ $tone }} reveal">
        <div class="max-w-2xl">
            <h2 id="block-{{ $index }}" class="section-title">{{ $data['title'] ?? '' }}</h2>
            @if (filled($data['text'] ?? null))<p class="mt-4 text-lg opacity-80">{{ $data['text'] }}</p>@endif
        </div>
        @if (filled($data['button_label'] ?? null) && filled($data['button_url'] ?? null))
            <a href="{{ $data['button_url'] }}" @class(['btn btn-lg shrink-0', 'btn-inverse' => $tone === 'dark', 'btn-primary' => $tone !== 'dark'])>{{ $data['button_label'] }}<x-ui.icon name="arrow" class="nudge" /></a>
        @endif
    </div>
</section>

{{-- One Sawa space or service in a list (CDC 9.4). --}}
@php /** @var \App\Models\Space $space */ use App\Support\Money; @endphp
<article class="work-card group" style="--cover-ratio: 4 / 3">
    <div class="work-media" @if ($space->cover_placeholder) style="background-image:url('{{ $space->cover_placeholder }}')" @endif>
        @if ($space->coverUrl())
            <img src="{{ $space->coverUrl(1200) }}" srcset="{{ $space->coverSrcset() }}" sizes="(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw"
                 width="{{ $space->cover_width }}" height="{{ $space->cover_height }}" alt="{{ $space->cover_alt }}" loading="lazy" decoding="async">
        @endif
    </div>
    <div class="grid gap-1.5">
        <p class="text-sm text-muted">{{ $space->kind->label() }}@if ($space->capacity) · {{ $settings->text('spaces.capacity') }} {{ $space->capacity }} {{ $settings->text('spaces.people') }}@endif</p>
        <h3 class="text-lg font-semibold tracking-tight text-balance"><a href="{{ $space->publicUrl() }}" class="stretched">{{ $space->name }}</a></h3>
        @if ($space->summary)<p class="text-ink-soft">{{ $space->summary }}</p>@endif
        <p class="font-semibold tabular-nums">{{ $space->price ? Money::fcfa($space->price).' '.$space->price_unit->per() : $settings->text('spaces.on_request') }}</p>
    </div>
</article>

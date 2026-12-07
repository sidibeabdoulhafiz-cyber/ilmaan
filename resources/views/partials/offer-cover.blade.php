{{-- The cover of a course, pack or product card, shown only when one was uploaded (D049). --}}
@php /** @var \App\Models\Course|\App\Models\Pack|\App\Models\DigitalProduct $offer */ @endphp
@if ($offer->coverUrl())
    <div class="work-media" style="--cover-ratio: 16 / 9;@if ($offer->cover_placeholder) background-image:url('{{ $offer->cover_placeholder }}')@endif">
        <img src="{{ $offer->coverUrl(1200) }}" srcset="{{ $offer->coverSrcset() }}" sizes="{{ $sizes ?? '(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw' }}"
             width="{{ $offer->cover_width }}" height="{{ $offer->cover_height }}" alt="{{ $offer->cover_alt }}" loading="lazy" decoding="async">
    </div>
@endif

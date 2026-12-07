{{-- The cover photo behind a page's dark hero, under a gradient that keeps the title readable (D048, D049). --}}
<div class="hero-photo" @if ($model->cover_placeholder) style="background-image:url('{{ $model->cover_placeholder }}')" @endif>
    <img src="{{ $model->coverUrl(1200) }}" srcset="{{ $model->coverSrcset() }}" sizes="100vw"
         width="{{ $model->cover_width }}" height="{{ $model->cover_height }}" alt="{{ $model->cover_alt }}" fetchpriority="high" decoding="async">
</div>

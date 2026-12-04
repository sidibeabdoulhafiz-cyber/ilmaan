{{-- Two-line heading with accent second line (owner's design reference). --}}
@if (! empty($label))<p class="section-label">{{ $label }}</p>@endif
<h2 id="{{ $id }}" class="section-title">{{ $title }}@if (! empty($accent))<span class="title-accent">{{ $accent }}</span>@endif</h2>

@php $target = $logo->targetUrl(); @endphp
<li @class(['logo-item shrink-0', 'logo-item--dark' => $logo->logo_on_dark])>
    @if ($target)
        <a href="{{ $target }}" @if (! str_starts_with($target, url('/'))) rel="noopener" target="_blank" @endif @if ($copy) tabindex="-1" @endif>
    @endif
    <img src="{{ $logo->logoUrl() }}" alt="{{ $copy ? '' : $logo->name }}" width="{{ $logo->logo_width ?: 160 }}" height="{{ $logo->logo_height ?: 80 }}" loading="lazy" decoding="async">
    @if ($target)</a>@endif
</li>

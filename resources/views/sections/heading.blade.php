{{-- Section heading: eyebrow, title, optional accent second line (owner's reference), optional lead on the right. --}}
<div @class(['grid gap-6', 'lg:grid-cols-12 lg:items-end' => ! empty($lead)])>
    <div @class(['lg:col-span-7' => ! empty($lead)])>
        @if (! empty($label))<p class="eyebrow">{{ $label }}</p>@endif
        <h2 id="{{ $id }}" class="section-title mt-4">{{ $title }}@if (! empty($accent))<span class="title-accent">{{ $accent }}</span>@endif</h2>
    </div>
    @if (! empty($lead))<p class="lead lg:col-span-5">{{ $lead }}</p>@endif
</div>

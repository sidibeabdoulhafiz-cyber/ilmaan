{{-- Section heading: eyebrow, title, optional accent second line (owner's reference), optional lead on the right. --}}
<div @class(['grid gap-6', 'lg:grid-cols-12 lg:items-end' => ! empty($lead)])>
    <div @class(['lg:col-span-7' => ! empty($lead)])>
        {{-- The small label is dropped when it only repeats the title. --}}
        @php $showLabel = ! empty($label) && mb_strtolower(trim($label)) !== mb_strtolower(trim((string) $title)); @endphp
        @if ($showLabel)<p class="eyebrow">{{ $label }}</p>@endif
        <h2 id="{{ $id }}" @class(['section-title', 'mt-4' => $showLabel])>{{ $title }}@if (! empty($accent))<span class="title-accent">{{ $accent }}</span>@endif</h2>
    </div>
    @if (! empty($lead))<p class="lead lg:col-span-5">{{ $lead }}</p>@endif
</div>

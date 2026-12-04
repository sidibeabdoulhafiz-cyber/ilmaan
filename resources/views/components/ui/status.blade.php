@props(['status'])
@php
    $tone = match ($status->value) {
        'paid', 'success', 'accepted', 'validated', 'done' => 'status-success',
        'unpaid', 'pending', 'sent', 'submitted', 'in_progress' => 'status-warning',
        'failed', 'declined', 'cancelled', 'expired', 'spam' => 'status-danger',
        default => 'status-neutral',
    };
@endphp
<span {{ $attributes->merge(['class' => 'status '.$tone]) }}>{{ $status->label() }}</span>

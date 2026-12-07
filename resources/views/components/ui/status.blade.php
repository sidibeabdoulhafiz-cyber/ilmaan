@props(['status'])
@php
    $tone = match ($status->value) {
        'paid', 'success', 'accepted', 'validated', 'done', 'delivered', 'approved', 'confirmed', 'completed', 'acquired', 'rewarded' => 'status-success',
        'active', 'scheduled' => 'status-info',
        'unpaid', 'pending', 'sent', 'submitted', 'requested', 'quoted', 'in_progress', 'awaiting_client', 'changes_requested', 'qualified' => 'status-warning',
        'failed', 'declined', 'cancelled', 'expired', 'spam', 'revoked', 'rejected', 'suspended' => 'status-danger',
        default => 'status-neutral',
    };
@endphp
<span {{ $attributes->merge(['class' => 'status '.$tone]) }}>{{ $status->label() }}</span>

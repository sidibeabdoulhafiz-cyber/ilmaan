<x-layouts.auth :title="__('emails.unsubscribe_title')">
    @if ($done)
        <p class="alert alert-success" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ __('emails.unsubscribe_done') }}</p>
        <p class="mt-4 text-sm text-muted">{{ __('emails.unsubscribe_back') }}</p>
    @else
        <form method="POST" action="{{ route('email.unsubscribe.confirm', $token) }}" class="grid gap-4" data-busy>
            @csrf
            <p>{{ __('emails.unsubscribe_question') }}</p>
            <button class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('emails.unsubscribe_submit') }}</button>
        </form>
    @endif
</x-layouts.auth>

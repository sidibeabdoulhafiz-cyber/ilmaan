@php
    use App\Enums\StageStatus;
    $used = $project->revisionsUsed();
@endphp
<x-layouts.client :title="$project->title" active="/espace/projets">
    <a href="{{ route('client.projects') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ __('client.projects_title') }}</a>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">{{ $project->number }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-balance">{{ $project->title }}</h1>
            <p class="mt-1 text-muted">
                @if ($project->pack){{ __('client.pack_prefix', ['name' => $project->pack->name]) }}@endif
                @if ($project->assigneeName()) · {{ __('client.designer', ['name' => $project->assigneeName()]) }}@endif
                @if ($project->due_on) · {{ __('client.due_on', ['date' => $project->due_on->format('d/m/Y')]) }}@endif
            </p>
        </div>
        <x-ui.status :status="$project->status" />
    </header>

    @if ($current?->isAwaitingClient())
        <section class="card border-ink sm:p-8" aria-labelledby="review-title">
            <p class="eyebrow">{{ __('client.awaiting_you') }}</p>
            <h2 id="review-title" class="mt-3 mb-5 text-2xl font-bold tracking-tight">{{ $current->label() }}</h2>
            @include('partials.stage-review', [
                'stage' => $current,
                'previewUrl' => $current->previewUrlFor(signed: false),
                'action' => route('client.projects.decide', [$project, $current]),
                'revisionsLeft' => $project->revisions_included - $used,
            ])
        </section>
    @endif

    @if ($project->hasDelivery())
        <section class="rounded-[var(--ilm-radius-lg)] bg-night p-6 text-white sm:p-8" aria-labelledby="delivery-title">
            <p id="delivery-title" class="text-xs font-semibold tracking-[0.14em] text-white/60 uppercase">{{ __('client.delivery') }}</p>
            @if ($project->isPaidUp())
                <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.delivery_ready') }}</p>
                <a href="{{ route('client.projects.download', $project) }}" class="btn btn-inverse mt-6"><x-ui.icon name="download" />{{ __('client.delivery_download') }}</a>
            @else
                <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.delivery_ready') }}</p>
                <p class="mt-1 text-white/75">{{ __('client.delivery_locked') }}</p>
                @php
                    // The invoice left to pay, straight from here (CDC 4: no dead end).
                    $unpaid = $project->quote_id ? \App\Models\Invoice::query()->where('quote_id', $project->quote_id)->where('status', \App\Enums\InvoiceStatus::Unpaid->value)->oldest('id')->first() : null;
                @endphp
                @if ($unpaid)
                    <a href="{{ route('client.invoices.show', $unpaid) }}" class="btn btn-inverse mt-6">{{ __('client.delivery_pay', ['amount' => \App\Support\Money::fcfa($unpaid->amount)]) }}<x-ui.icon name="arrow" class="nudge" /></a>
                @else
                    <a href="{{ route('client.billing') }}" class="btn btn-inverse mt-6">{{ __('client.delivery_invoices') }}<x-ui.icon name="arrow" class="nudge" /></a>
                @endif
            @endif
        </section>
    @endif

    <section class="card" aria-labelledby="stages-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="stages-title" class="text-lg font-semibold">{{ __('client.stages') }}</h2>
            <p class="text-sm text-muted tabular-nums">{{ __('client.revisions', ['used' => $used, 'included' => $project->revisions_included]) }}</p>
        </div>
        <ol class="mt-4 grid gap-0">
            @foreach ($project->stages as $stage)
                @php
                    [$dot, $text] = match ($stage->status) {
                        StageStatus::Approved => ['bg-success text-white', 'text-muted'],
                        StageStatus::Pending => ['border border-line bg-surface text-muted', 'text-muted'],
                        StageStatus::AwaitingClient, StageStatus::ChangesRequested => ['bg-accent text-ink', 'font-semibold'],
                        default => ['bg-ink text-surface', 'font-semibold'],
                    };
                @endphp
                <li class="relative flex items-start gap-4 pb-5 last:pb-0 before:absolute before:top-8 before:bottom-0 before:left-[0.9375rem] before:w-px before:bg-line last:before:hidden">
                    <span class="relative grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold {{ $dot }}" aria-hidden="true">
                        @if ($stage->status === StageStatus::Approved)<x-ui.icon name="check" class="size-4" />@else{{ $loop->iteration }}@endif
                    </span>
                    <span class="grid gap-0.5 pt-1">
                        <span class="{{ $text }}">{{ $stage->label() }}</span>
                        <span class="text-sm text-muted">{{ $stage->status->label() }}@if ($stage->decided_at && $stage->status === StageStatus::Approved) · {{ $stage->decided_at->format('d/m/Y') }}@endif</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="card" id="messages" aria-labelledby="messages-title">
        <h2 id="messages-title" class="text-lg font-semibold">{{ __('client.messages') }}</h2>
        <div class="mt-4 grid gap-3">
            @forelse ($project->comments as $comment)
                <article class="grid max-w-[85%] gap-1 rounded-[var(--ilm-radius-lg)] px-4 py-3 {{ $comment->from_team ? 'justify-self-start bg-surface-alt' : 'justify-self-end bg-ink text-surface' }}">
                    <p class="whitespace-pre-line">{{ $comment->body }}</p>
                    <p class="text-xs {{ $comment->from_team ? 'text-muted' : 'text-white/60' }}">{{ $comment->from_team ? ($comment->author->name ?? __('client.team')) : __('client.you') }} · {{ $comment->created_at->format('d/m/Y H:i') }}</p>
                </article>
            @empty
                <p class="empty-state">{{ __('client.messages_empty') }}</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('client.projects.comment', $project) }}" class="mt-5 grid gap-3" data-busy>
            @csrf
            <label for="comment-body" class="sr-only">{{ __('client.message_label') }}</label>
            <textarea id="comment-body" name="body" rows="3" maxlength="3000" required class="field py-3" placeholder="{{ __('client.message_placeholder') }}" @error('body') aria-invalid="true" aria-describedby="comment-body-error" @enderror>{{ old('body') }}</textarea>
            @error('body')<p id="comment-body-error" class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-primary"><span class="spinner busy-spinner"></span>{{ __('client.send') }}</button>
                @if ($whatsapp)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}?text={{ rawurlencode(__('client.whatsapp_text', ['number' => $project->number, 'title' => $project->title])) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline"><x-ui.icon name="chat" />{{ __('client.whatsapp') }}</a>
                @endif
            </div>
        </form>
    </section>

    @if ($project->decisions->isNotEmpty())
        <section class="card" aria-labelledby="history-title">
            <h2 id="history-title" class="text-lg font-semibold">{{ __('client.history') }}</h2>
            <ul class="mt-3">
                @foreach ($project->decisions as $decision)
                    <li class="grid gap-1 border-t border-line py-3 first:border-t-0 sm:grid-cols-[8rem_1fr] sm:gap-4">
                        <span class="text-sm text-muted tabular-nums">{{ $decision->created_at->format('d/m/Y H:i') }}</span>
                        <span>
                            <span class="font-semibold">{{ $decision->stage->label() }} : {{ $decision->decision->label() }}</span>
                            <span class="text-sm text-muted"> · {{ $decision->channel->label() }}</span>
                            @if ($decision->comment)<span class="mt-1 block whitespace-pre-line text-ink-soft">{{ $decision->comment }}</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.client>

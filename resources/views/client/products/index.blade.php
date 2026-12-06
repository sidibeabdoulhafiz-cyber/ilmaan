@php use App\Support\Money; @endphp
<x-layouts.client :title="__('products.title')" active="/espace/produits">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('products.title') }}</h1>
    @if (session('status'))
        <p class="alert alert-success" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
    @endif
    @error('download')<p class="alert alert-danger" role="alert">{{ $message }}</p>@enderror

    @forelse ($licenses as $license)
        @php $product = $license->product; @endphp
        <section class="card rise rise-1 grid gap-4" aria-labelledby="license-{{ $license->id }}">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="license-{{ $license->id }}" class="text-lg font-semibold">{{ $product->title }}</h2>
                    <p class="text-sm text-muted">{{ __('products.code') }} : <span class="font-semibold tabular-nums text-ink">{{ $license->code }}</span></p>
                </div>
                <x-ui.status :status="$license->status" />
            </header>

            @if ($license->invoice && ! $license->invoice->isPaid() && ! $license->isActive())
                <a href="{{ route('client.invoices.show', $license->invoice) }}" class="btn btn-primary w-full sm:w-auto sm:justify-self-start">{{ __('products.pay', ['amount' => Money::fcfa($license->invoice->amountDue())]) }}<x-ui.icon name="arrow" class="nudge" /></a>
            @endif

            @can('use', $license)
                @if ($product->access_instructions)<p class="text-sm whitespace-pre-line text-ink-soft">{{ $product->access_instructions }}</p>@endif
                <div class="flex flex-wrap gap-3">
                    @if ($product->file_path)
                        @if ($license->downloadsLeft() === 0)
                            <p class="text-sm text-muted">{{ __('products.no_downloads_left') }}</p>
                        @else
                            <a href="{{ route('client.products.download', $license) }}" class="btn btn-primary"><x-ui.icon name="download" />{{ __('products.download') }}</a>
                        @endif
                    @endif
                    @if ($product->access_url)
                        <a href="{{ $product->access_url }}" class="btn btn-outline" target="_blank" rel="noopener noreferrer">{{ __('products.open') }}<x-ui.icon name="arrow-up-right" /></a>
                    @endif
                </div>
                @if ($product->file_path && ($left = $license->downloadsLeft()) !== null && $left > 0)
                    <p class="text-sm text-muted">{{ trans_choice('products.downloads_left', $left, ['count' => $left]) }}</p>
                @endif
            @endcan
        </section>
    @empty
        <section class="card rise rise-1"><p class="empty-state">{{ __('products.empty') }}</p></section>
    @endforelse

    <form method="POST" action="{{ route('client.products.redeem') }}" class="card rise rise-2 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end" data-busy>
        @csrf
        <h2 class="text-lg font-semibold sm:col-span-2">{{ __('products.redeem_title') }}</h2>
        <x-field name="code" :label="__('products.redeem_label')" autocomplete="off" placeholder="ILM-XXXX-XXXX" autocapitalize="characters" spellcheck="false" maxlength="20" required />
        <button class="btn btn-outline"><span class="spinner busy-spinner"></span>{{ __('products.redeem_submit') }}</button>
    </form>
</x-layouts.client>

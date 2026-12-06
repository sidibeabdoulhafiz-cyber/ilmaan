@php use App\Support\Money; @endphp
<x-layouts.client :title="__('products.buy_title')" active="/espace/produits">
    <a href="{{ $product->publicUrl() }}" class="inline-flex min-h-12 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ $product->title }}</a>
    <header>
        <p class="eyebrow">{{ __('products.buy_title') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ $product->title }}</h1>
        @if ($product->tagline)<p class="mt-2 text-muted">{{ $product->tagline }}</p>@endif
    </header>
    <form method="POST" action="{{ route('client.products.buy.store', $product) }}" class="card grid gap-4" data-busy>
        @csrf
        @if ($product->features)
            <ul class="grid gap-2 text-sm">
                @foreach ($product->features as $feature)<li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-accent-text" />{{ $feature }}</li>@endforeach
            </ul>
        @endif
        @error('product')<p class="field-error">{{ $message }}</p>@enderror
        <button class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ $product->price > 0 ? __('products.buy_submit', ['amount' => Money::fcfa($product->price)]) : __('products.get_free') }}<x-ui.icon name="arrow" class="nudge" /></button>
    </form>
</x-layouts.client>

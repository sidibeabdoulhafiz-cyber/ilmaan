@php use App\Support\Money; @endphp
<section id="produits" class="section container-page scroll-mt-20" aria-labelledby="products-title">
    @include('sections.heading', ['id' => 'products-title', 'label' => $settings->text('products.label'), 'title' => $settings->text('products.title')])
    <ol class="mt-14 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($products as $i => $product)
            <li class="reveal group pack-col">
                @include('partials.offer-cover', ['offer' => $product])
                <span class="index text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="text-2xl font-bold tracking-tight"><a href="{{ $product->publicUrl() }}" class="stretched">{{ $product->title }}</a></h3>
                @if ($product->tagline)<p class="text-muted">{{ $product->tagline }}</p>@endif
                <p class="text-lg font-semibold tabular-nums">{{ $product->price === null ? $settings->text('products.on_request') : ($product->price === 0 ? $settings->text('products.free') : Money::fcfa($product->price)) }}</p>
                @if ($product->features)
                    <ul class="mt-auto grid gap-2 border-t border-line pt-4 text-sm">
                        @foreach (array_slice($product->features, 0, 3) as $feature)<li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-accent-text" />{{ $feature }}</li>@endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>
</section>

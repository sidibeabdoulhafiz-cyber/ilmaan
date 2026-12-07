@php
    use App\Support\Money;
    $description = $product->seo_description ?: ($product->tagline ?: $product->title.' — '.$entity->name.'.');
    $priceLabel = $product->price === null ? $settings->text('products.on_request') : ($product->price === 0 ? $settings->text('products.free') : Money::fcfa($product->price));
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->title,
        'description' => $description,
        'brand' => ['@type' => 'Organization', 'name' => $entity->name],
    ];
    if ($product->coverUrl()) {
        $data['image'] = \App\Support\StructuredData::absolute($product->coverUrl(2000));
    }
    if ($product->price !== null) {
        $data['offers'] = ['@type' => 'Offer', 'price' => (string) $product->price, 'priceCurrency' => 'XOF', 'availability' => 'https://schema.org/InStock', 'url' => $product->publicUrl()];
    }
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$product->seo_title ?: $product->title.' — '.$entity->name" :description="$description" :canonical="$product->publicUrl()" :image="$product->coverUrl(1200)"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$settings->text('products.title'), url($entity->slug.'#produits')], [$product->title, $product->publicUrl()]]">
    <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section @class(['hero', 'hero--photo' => $product->coverUrl(), 'hero--aurora' => ! $product->coverUrl()]) aria-labelledby="product-title">
        @if ($product->coverUrl())@include('partials.hero-photo', ['model' => $product])@endif
        <div class="container-page grid w-full gap-10 pt-14 pb-16 md:pt-20 md:pb-24 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <nav aria-label="Fil d’Ariane" class="rise flex flex-wrap items-center gap-2 text-sm text-white/60">
                    <a href="{{ url($entity->publicPath()) }}" class="tap hover:text-white">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                    <a href="{{ url($entity->slug.'#produits') }}" class="tap hover:text-white">{{ $settings->text('products.title') }}</a>
                </nav>
                <h1 id="product-title" class="hero-title rise rise-1 mt-6">{{ $product->title }}</h1>
                @if ($product->tagline)<p class="rise rise-2 mt-5 max-w-2xl text-xl text-white/75">{{ $product->tagline }}</p>@endif
            </div>
            <div class="rise rise-3 lg:col-span-4">
                <p class="text-3xl font-bold tabular-nums">{{ $priceLabel }}</p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if ($product->isForSale())
                        <a href="{{ route('client.products.buy', $product) }}" class="btn btn-inverse btn-lg w-full sm:w-auto">{{ $settings->text('products.buy') }}<x-ui.icon name="arrow" class="nudge" /></a>
                    @else
                        <a href="#contact" class="btn btn-inverse btn-lg w-full sm:w-auto">{{ $settings->text('courses.contact') }}</a>
                    @endif
                    <x-ui.share :url="$product->publicUrl()" :title="$product->title.' — '.$entity->name" :text="$description" tone="dark" />
                </div>
                @if ($product->isForSale())<p class="mt-3 text-sm text-white/60">{{ $settings->text('products.delivery') }}</p>@endif
            </div>
        </div>
    </section>

    <section class="section container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @if ($product->description)<p class="text-xl leading-relaxed whitespace-pre-line text-ink-soft">{{ $product->description }}</p>@endif
        </div>
        @if ($product->features)
            <div class="lg:col-span-4 lg:col-start-9">
                <h2 class="text-xl font-bold tracking-tight">{{ $settings->text('products.contents') }}</h2>
                <ul class="mt-4 grid gap-3">
                    @foreach ($product->features as $feature)<li class="flex gap-3 border-t border-line pt-3"><x-ui.icon name="check" class="mt-1 size-5 shrink-0 text-accent-text" />{{ $feature }}</li>@endforeach
                </ul>
            </div>
        @endif
    </section>
    @include('sections.contact')
</x-layouts.public>

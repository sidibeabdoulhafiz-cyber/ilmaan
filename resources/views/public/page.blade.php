{{-- CDC 6: a page built from blocks in the admin (D056). The first hero block, if any, gives the page its photo for sharing. --}}
@php
    use Illuminate\Support\Facades\Storage;
    $first = collect($blocks)->first(fn (array $block): bool => filled($block['data']['text'] ?? null) || filled($block['data']['lead'] ?? null));
    $description = $page->seo_description ?: \Illuminate\Support\Str::limit((string) ($first['data']['text'] ?? $first['data']['lead'] ?? $page->title.' — '.$entity->name), 155);
    $heroImage = collect($blocks)->firstWhere('type', 'hero')['data']['image'] ?? null;
    $hasHero = ($blocks[0]['type'] ?? null) === 'hero';
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$page->seo_title ?: $page->title.' — '.$entity->name" :description="$description" :canonical="$page->publicUrl()"
    :image="$heroImage ? Storage::disk('site')->url($heroImage) : null" :robots="$isPreview && ! $page->isLive() ? 'noindex, nofollow' : null"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$page->title, $page->publicUrl()]]">
    @if ($isPreview && ! $page->isLive())
        <p class="bg-warning-soft py-2 text-center text-sm font-semibold text-warning" role="status">Aperçu : cette page n’est pas encore visible des visiteurs.</p>
    @endif
    @unless ($hasHero)
        <h1 class="sr-only">{{ $page->title }}</h1>
    @endunless
    @foreach ($blocks as $index => $block)
        @include('blocks.'.$block['type'], ['data' => $block['data'], 'index' => $index, 'isFirst' => $index === 0])
    @endforeach
</x-layouts.public>

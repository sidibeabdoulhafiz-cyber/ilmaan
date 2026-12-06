<x-layouts.client :title="__('client.favorites_title')" active="/espace/favoris">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('client.favorites_title') }}</h1>
    @if ($items->isNotEmpty())
        <div class="work-grid rise rise-1 lg:grid-cols-2">
            @foreach ($items as $item)@include('partials.portfolio-card', ['item' => $item, 'headingLevel' => 2])@endforeach
        </div>
    @else
        <p class="empty-state rise rise-1">{{ __('client.favorites_empty') }}</p>
    @endif
</x-layouts.client>

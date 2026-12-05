<x-layouts.client title="Mes favoris" active="/espace/favoris">
    <h1 class="rise text-3xl font-bold tracking-tight">Mes favoris</h1>
    @if ($items->isNotEmpty())
        <div class="work-grid rise rise-1 lg:grid-cols-2">
            @foreach ($items as $item)@include('partials.portfolio-card', ['item' => $item])@endforeach
        </div>
    @else
        <p class="empty-state rise rise-1">Touchez le cœur d’une réalisation du portfolio pour la retrouver ici.</p>
    @endif
</x-layouts.client>

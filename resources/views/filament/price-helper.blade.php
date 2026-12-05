@php($f = \App\Filament\Components\PriceHelper::class)
<div class="grid gap-3 text-sm">
    <div>
        <p class="font-medium">Si {{ $f::format($amount) }} est le prix affiché au client</p>
        <ul class="mt-1 flex flex-wrap gap-2">
            <li><x-filament::badge color="gray">Encaissement : {{ $f::format($collection) }}</x-filament::badge></li>
            <li><x-filament::badge color="gray">Retrait estimé (k = {{ $batch }}) : {{ $f::format(round($withdrawal)) }}</x-filament::badge></li>
            <li><x-filament::badge color="info">Total des frais : {{ $f::format(round($total)) }}</x-filament::badge></li>
            <li><x-filament::badge color="success">Net retirable : {{ $f::format(floor($net)) }}</x-filament::badge></li>
        </ul>
    </div>
    @if ($small)
        <x-filament::badge color="warning">Petit montant : les {{ $fixed }} FCFA fixes du retrait ne sont rentabilisés qu’en regroupant plusieurs paiements avant de retirer.</x-filament::badge>
    @endif
    <div>
        <p class="font-medium">Pour recevoir {{ $f::format($amount) }} net</p>
        <ul class="mt-1 grid gap-1">
            <li>Prix minimal exact : <strong>{{ $f::format($suggestions['exact']['price']) }}</strong> (net {{ $f::format(floor($suggestions['exact']['net'])) }})</li>
            <li>Arrondi à {{ $step }} : <strong>{{ $f::format($suggestions['step']['price']) }}</strong> (net {{ $f::format(floor($suggestions['step']['net'])) }})</li>
            <li>Centaine supérieure : <strong>{{ $f::format($suggestions['hundred']['price']) }}</strong> (net {{ $f::format(floor($suggestions['hundred']['net'])) }})</li>
            <li>Millier supérieur : <strong>{{ $f::format($suggestions['thousand']['price']) }}</strong> (net {{ $f::format(floor($suggestions['thousand']['net'])) }})</li>
        </ul>
    </div>
    <p class="text-gray-500">Conseil : intégrez le montant arrondi directement dans le prix plutôt que d’afficher une ligne « frais » au moment du paiement. Les clients valident plus facilement un prix clair, tout compris.</p>
</div>

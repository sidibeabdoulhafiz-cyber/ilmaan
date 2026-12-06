{{-- CDC 18: views, clicks and click rate of each version of a tested announcement, since it started. Inline styles: the panel has no theme build. --}}
<div style="display: grid; gap: 1rem;">
    <p style="font-weight: 500;">{{ $verdict }}</p>
    <ul style="display: grid; gap: 0.75rem;">
        @foreach ($results as $result)
            <li style="display: grid; gap: 0.375rem;">
                <p>
                    <strong>{{ $result['label'] }}</strong> — {{ str($result['announcement']->title)->limit(60) }}
                    @unless ($result['announcement']->is_published)<x-filament::badge color="gray" style="display: inline-flex;">non publiée</x-filament::badge>@endunless
                </p>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <x-filament::badge color="gray">{{ number_format($result['views'], 0, ',', ' ') }} vues</x-filament::badge>
                    <x-filament::badge color="gray">{{ number_format($result['clicks'], 0, ',', ' ') }} clics</x-filament::badge>
                    <x-filament::badge color="info">{{ \App\Support\AbTest::percent($result['rate']) }} de clics</x-filament::badge>
                </div>
            </li>
        @endforeach
    </ul>
    <p style="font-size: 0.75rem; opacity: 0.7;">Une vue est comptée quand l’annonce s’affiche vraiment, une fois par visite et par demi-heure ; les robots sont ignorés.</p>
</div>

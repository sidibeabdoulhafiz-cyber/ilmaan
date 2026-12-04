<x-layouts.client :title="$brief->template->name" active="/espace/briefs">
    <a href="{{ route('client.briefs') }}" class="tap text-primary">← Mes briefs</a>
    <h1 class="text-2xl font-bold">{{ $brief->template->name }}</h1>
    @if ($brief->pack)<p class="text-muted">Pack : {{ $brief->pack->name }}</p>@endif

    @if ($brief->isEditable())
        <livewire:brief-wizard :brief="$brief" />
    @else
        <p class="card">Statut : <strong>{{ $brief->status->label() }}</strong>@if ($brief->submitted_at) · envoyé le {{ $brief->submitted_at->format('d/m/Y') }}@endif</p>
        @foreach ($summary as $section => $items)
            <section class="card">
                <h2 class="font-semibold">{{ $section }}</h2>
                <dl class="mt-2 grid gap-2">
                    @foreach ($items as $item)
                        <div class="border-t border-black/10 pt-2"><dt class="text-sm text-muted">{{ $item['label'] }}</dt><dd class="whitespace-pre-line">{{ $item['value'] }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endforeach
        <a href="{{ route('client.briefs.pdf', $brief) }}" class="btn btn-accent">Télécharger la synthèse (PDF)</a>
    @endif
</x-layouts.client>

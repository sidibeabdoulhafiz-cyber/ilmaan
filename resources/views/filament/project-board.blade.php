<x-filament-panels::page>
    {{-- Inline layout styles: the panel stylesheet is not rebuilt for custom pages. --}}
    <div style="display:grid;grid-auto-flow:column;grid-auto-columns:minmax(15rem,1fr);gap:1rem;overflow-x:auto;padding-bottom:.5rem">
        @foreach ($this->getColumns() as $column)
            <section aria-label="{{ $column['label'] }}" style="display:grid;align-content:start;gap:.75rem">
                <h2 style="display:flex;justify-content:space-between;font-weight:600;font-size:.875rem">
                    <span>{{ $column['label'] }}</span>
                    <x-filament::badge color="gray">{{ $column['projects']->count() }}</x-filament::badge>
                </h2>
                @forelse ($column['projects'] as $project)
                    @php $stage = $project->currentStage(); @endphp
                    <a href="{{ \App\Filament\Resources\Projects\ProjectResource::getUrl('view', ['record' => $project]) }}" style="display:block">
                        <x-filament::section compact>
                            <p style="font-size:.75rem;opacity:.7">{{ $project->number }}</p>
                            <p style="font-weight:600">{{ $project->title }}</p>
                            <p style="font-size:.875rem;opacity:.8">{{ $project->client->name }}</p>
                            <div style="display:flex;flex-wrap:wrap;gap:.375rem;margin-top:.5rem">
                                <x-filament::badge :color="$stage?->isAwaitingClient() ? 'warning' : ($stage?->status === \App\Enums\StageStatus::ChangesRequested ? 'danger' : 'info')">{{ $stage?->status->label() }}</x-filament::badge>
                                @if ($project->assigneeName())<x-filament::badge color="gray">{{ $project->assigneeName() }}</x-filament::badge>@endif
                            </div>
                        </x-filament::section>
                    </a>
                @empty
                    <p style="font-size:.875rem;opacity:.6">Aucun projet.</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-filament-panels::page>

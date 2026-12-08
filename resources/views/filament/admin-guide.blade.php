@php $guide = $this->guide(); @endphp
<x-filament-panels::page>
    <style>
        .ilm-guide { max-width: 72ch; line-height: 1.7; }
        .ilm-guide h2 { font-size: 1.25rem; font-weight: 700; margin: 2rem 0 .75rem; scroll-margin-top: 5rem; }
        .ilm-guide p, .ilm-guide ul, .ilm-guide ol { margin: 0 0 .9rem; }
        .ilm-guide ul { list-style: disc; padding-left: 1.4rem; }
        .ilm-guide ol { list-style: decimal; padding-left: 1.4rem; }
        .ilm-guide li { margin: .25rem 0; }
        .ilm-guide strong { font-weight: 600; }
        .ilm-guide code { font-size: .9em; padding: .1rem .3rem; border-radius: .25rem; background: rgb(0 0 0 / .06); }
    </style>
    <x-filament::section>
        <x-slot name="heading">Sommaire</x-slot>
        <ol class="grid gap-1 sm:grid-cols-2" style="list-style: decimal; padding-left: 1.4rem">
            @foreach ($guide['toc'] as $entry)
                <li><a href="#{{ $entry['id'] }}" class="text-primary-600 hover:underline">{{ $entry['title'] }}</a></li>
            @endforeach
        </ol>
    </x-filament::section>
    <x-filament::section>
        <div class="ilm-guide">{!! $guide['html'] !!}</div>
    </x-filament::section>
</x-filament-panels::page>

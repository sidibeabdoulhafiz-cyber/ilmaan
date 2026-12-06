{{-- The coming dates already taken for a space: closures and confirmed bookings, without any detail. --}}
@php /** @var \Illuminate\Support\Collection<int, array{from: \Illuminate\Support\Carbon, to: \Illuminate\Support\Carbon}> $taken */ @endphp
@if ($taken->isEmpty())
    <p class="text-muted">{{ $empty }}</p>
@else
    <ul class="border-b border-line text-sm">
        @foreach ($taken as $period)
            @php
                $from = $period['from']->copy()->locale('fr');
                $to = $period['to']->copy()->locale('fr');
                $sameDay = $from->isSameDay($to) || ($to->format('H:i') === '00:00' && $from->isSameDay($to->copy()->subSecond()));
                $wholeDays = $from->format('H:i') === '00:00' && $to->format('H:i') === '00:00';
            @endphp
            <li class="flex flex-wrap justify-between gap-x-3 gap-y-1 border-t border-line py-3">
                @if ($wholeDays && $sameDay)
                    <span class="font-medium">{{ ucfirst($from->translatedFormat('l j F Y')) }}</span>
                @elseif ($wholeDays)
                    <span class="font-medium">Du {{ $from->translatedFormat('j F') }} au {{ $to->copy()->subSecond()->translatedFormat('j F Y') }}</span>
                @elseif ($sameDay)
                    <span class="font-medium">{{ ucfirst($from->translatedFormat('l j F Y')) }}</span><span class="text-muted tabular-nums">{{ $from->format('H\hi') }} – {{ $to->format('H\hi') }}</span>
                @else
                    <span class="font-medium">Du {{ $from->translatedFormat('j F, H\hi') }} au {{ $to->translatedFormat('j F Y, H\hi') }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif

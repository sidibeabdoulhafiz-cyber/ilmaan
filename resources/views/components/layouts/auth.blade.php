@props(['title'])
@php
    $portal = \App\Models\Entity::query()->where('is_portal', true)->first();
    $settings = $portal ? new \App\Support\EntitySettings($portal) : null;
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    <link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface text-ink antialiased">
    <div class="brand-band" aria-hidden="true"></div>
    <div class="grid min-h-dvh lg:grid-cols-2">
        {{-- Brand panel (desktop): the signature, not a stock illustration. --}}
        <aside class="hero hero--aurora hidden flex-col justify-between p-12 lg:flex" aria-hidden="true">
            <span class="flex items-center gap-2.5"><span class="font-bold">ILMAAN</span></span>
            <p class="max-w-md text-3xl leading-tight font-bold tracking-tight">{{ $settings?->get('signature') ?: 'ILMAAN' }}</p>
            <p class="text-sm text-white/50">{{ $settings?->get('labels.group_switcher', 'Groupe ILMAAN') }}</p>
        </aside>

        <main class="flex flex-col px-5 py-8 sm:px-10">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2 self-start text-sm font-medium text-muted hover:text-ink">
                <x-ui.icon name="arrow-left" />{{ __('auth_ui.back_home') }}
            </a>
            <div class="mx-auto my-auto w-full max-w-sm py-10">
                <h1 class="rise text-3xl font-bold tracking-tight">{{ $title }}</h1>
                @if (session('status'))
                    <p class="alert alert-success mt-6" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
                @endif
                <div class="rise rise-1 mt-8">{{ $slot }}</div>
            </div>
        </main>
    </div>
    @include('partials.busy-forms')
</body>
</html>

@php
    $settings = new \App\Support\EntitySettings($project->entity);
    $answered = ! $stage->isAwaitingClient();
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $stage->label() }} — {{ $project->number }}</title>
    <link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface-alt text-ink antialiased">
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex min-h-16 max-w-3xl items-center gap-2.5 px-5">
            <span class="brand-mark size-8" aria-hidden="true">ilm</span>
            <span class="leading-none"><span class="block font-bold">{{ $settings->get('header.logo_text', $project->entity->name) }}</span><span class="block text-xs text-muted">Validation de projet</span></span>
        </div>
    </header>
    <main class="mx-auto grid max-w-3xl gap-6 px-5 py-8 sm:py-12">
        @if (session('status'))
            <p role="status" class="alert alert-success"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
        @endif
        <header class="grid gap-2">
            <p class="eyebrow">{{ $project->number }} · {{ $project->title }}</p>
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ $stage->label() }}</h1>
            <p class="text-muted">Bonjour {{ \Illuminate\Support\Str::before($project->client->name, ' ') ?: $project->client->name }}, voici l’étape à valider.</p>
        </header>
        <section class="card sm:p-8" aria-label="Étape à valider">
            @if ($answered)
                <div class="grid justify-items-start gap-3">
                    <span class="grid size-12 place-items-center rounded-full bg-success-soft text-success"><x-ui.icon name="check" class="size-6" /></span>
                    <p class="text-lg font-semibold">Votre réponse pour cette étape est enregistrée.</p>
                    <p class="text-muted">Ce lien ne sert plus. Vous recevrez un nouveau lien à la prochaine étape.</p>
                </div>
            @else
                @include('partials.stage-review', [
                    'previewUrl' => $stage->previewUrlFor(signed: true),
                    'action' => request()->fullUrl(),
                    'revisionsLeft' => $project->revisions_included - $project->revisionsUsed(),
                ])
            @endif
        </section>
        <p class="text-sm text-muted">Vous avez un compte ? <a href="{{ route('client.projects.show', $project) }}" class="link">Suivez tout votre projet dans votre espace client</a>.</p>
    </main>
    @include('partials.busy-forms')
</body>
</html>

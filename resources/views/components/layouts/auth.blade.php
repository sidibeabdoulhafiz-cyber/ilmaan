@props(['title'])
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface-alt text-ink antialiased">
    <main class="container-page flex min-h-dvh flex-col justify-center py-10">
        <div class="card mx-auto w-full max-w-md">
            <p><a href="{{ url('/') }}" class="tap font-display font-bold text-primary">{{ __('auth_ui.back_home') }}</a></p>
            <h1 class="mt-2 text-2xl font-bold">{{ $title }}</h1>
            @if (session('status'))
                <p class="notice mt-4" role="status">{{ session('status') }}</p>
            @endif
            <div class="mt-6">{{ $slot }}</div>
        </div>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Paiement de test</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface-alt text-ink antialiased">
    <main class="container-page grid max-w-md gap-4 py-10">
        <p class="badge w-fit">Environnement de test</p>
        <h1 class="text-2xl font-bold">Paiement de test</h1>
        <div class="card">
            <p>Montant : <strong>{{ \App\Support\Money::fcfa((int) $state['amount']) }}</strong></p>
            @if ($state['reference'])<p>Facture : {{ $state['reference'] }}</p>@endif
            <p class="mt-2 text-sm text-muted">Aucune somme réelle n’est débitée. Choisissez le résultat à simuler.</p>
        </div>
        @if ($state['status'] === 'pending')
            <form method="POST" action="{{ route('fake-checkout.complete', $session) }}" class="grid gap-3">
                @csrf
                <button name="outcome" value="success" class="btn btn-primary">Simuler un paiement réussi</button>
                <button name="outcome" value="failure" class="btn btn-ghost border border-black/20">Simuler un échec</button>
            </form>
        @else
            <p class="card">Cette session est terminée.</p>
        @endif
    </main>
</body>
</html>

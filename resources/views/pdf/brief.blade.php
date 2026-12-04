<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Brief {{ $brief->template->name }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #14181f; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 14px; margin: 18px 0 6px; border-bottom: 2px solid #14181f; padding-bottom: 2px; }
        dt { color: #555; margin-top: 8px; }
        dd { margin: 2px 0 0; white-space: pre-line; }
        .muted { color: #555; }
    </style>
</head>
<body>
    <h1>{{ $brief->entity->name }} — Brief « {{ $brief->template->name }} »</h1>
    <p class="muted">{{ $brief->client->name }} · {{ $brief->client->email }} · envoyé le {{ $brief->submitted_at?->format('d/m/Y') }}@if ($brief->pack) · pack {{ $brief->pack->name }}@endif</p>
    @foreach ($summary as $section => $items)
        <h2>{{ $section }}</h2>
        <dl>
            @foreach ($items as $item)<dt>{{ $item['label'] }}</dt><dd>{{ $item['value'] }}</dd>@endforeach
        </dl>
    @endforeach
</body>
</html>

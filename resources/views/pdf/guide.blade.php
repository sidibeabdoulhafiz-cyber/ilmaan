<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — ILMAAN</title>
    <style>
        @page { margin: 22mm 18mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; line-height: 1.55; color: #14181f; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 22px 0 6px; padding-top: 8px; border-top: 1px solid #ddd; page-break-after: avoid; }
        p, li { margin: 0 0 6px; }
        ul, ol { padding-left: 18px; margin: 0 0 8px; }
        code { font-family: "DejaVu Sans Mono", monospace; font-size: 10px; }
        .muted { color: #555; }
        .toc { margin: 16px 0 8px; padding: 10px 14px; background: #f4f5f7; }
        .toc li { margin: 0 0 2px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="muted">ILMAAN · mis à jour le {{ $updatedAt->format('d/m/Y') }}</p>
    <ol class="toc">
        @foreach ($toc as $entry)<li>{{ $entry['title'] }}</li>@endforeach
    </ol>
    {!! $html !!}
</body>
</html>

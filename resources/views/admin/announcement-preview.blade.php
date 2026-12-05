<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Aperçu — {{ $announcement->title ?: 'Annonce' }}</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; background: #eef0f3; color: #14181f; }
        header { padding: 16px 24px; display: flex; flex-wrap: wrap; gap: 12px; align-items: baseline; justify-content: space-between; }
        h1 { font-size: 18px; margin: 0; }
        p { margin: 4px 0 0; color: #5b6472; font-size: 14px; }
        .frames { display: flex; flex-wrap: wrap; gap: 24px; padding: 0 24px 24px; align-items: flex-start; }
        figure { margin: 0; }
        figcaption { font-size: 13px; font-weight: 600; margin-bottom: 8px; }
        .mobile iframe { width: 375px; height: 740px; border: 0; border-radius: 24px; background: #fff; box-shadow: 0 10px 30px rgb(0 0 0 / .15); }
        .desktop .viewport { width: 640px; height: 400px; overflow: hidden; border-radius: 10px; background: #fff; box-shadow: 0 10px 30px rgb(0 0 0 / .15); }
        .desktop iframe { width: 1280px; height: 800px; border: 0; transform: scale(.5); transform-origin: 0 0; }
        a { color: #1d5eb8; }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>Aperçu : {{ $announcement->title ?: 'Annonce' }}</h1>
            <p>{{ $announcement->kind->label() }} · {{ $announcement->is_published ? 'Publiée' : 'Pas encore publiée : seuls vous voyez cet aperçu.' }} Les popups s’ouvrent après un court délai.</p>
        </div>
        <a href="{{ $url }}" target="_blank" rel="noopener">Ouvrir en grand</a>
    </header>
    <div class="frames">
        <figure class="mobile"><figcaption>Mobile</figcaption><iframe src="{{ $url }}" title="Aperçu mobile"></iframe></figure>
        <figure class="desktop"><figcaption>Ordinateur</figcaption><div class="viewport"><iframe src="{{ $url }}" title="Aperçu ordinateur"></iframe></div></figure>
    </div>
</body>
</html>

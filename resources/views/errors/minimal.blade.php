<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>
        @font-face{font-family:Poppins;font-weight:400;font-display:swap;src:url('/fonts/poppins-latin-400-normal.woff2') format('woff2')}
        @font-face{font-family:Poppins;font-weight:600;font-display:swap;src:url('/fonts/poppins-latin-600-normal.woff2') format('woff2')}
        @font-face{font-family:Poppins;font-weight:700;font-display:swap;src:url('/fonts/poppins-latin-700-normal.woff2') format('woff2')}
        html{background:#0b1220}
        body{margin:0;font-family:Poppins,system-ui,sans-serif;line-height:1.65;display:grid;place-items:center;min-height:100vh;background:radial-gradient(60% 70% at 85% 0%,#1d5eb8 0%,transparent 70%),#0b1220;color:#fff}
        main{max-width:32rem;padding:2rem;text-align:center}
        h1{margin:0;font-size:clamp(2rem,6vw,3rem);line-height:1.1;letter-spacing:-.03em;text-wrap:balance}
        p{margin:1rem 0 0;color:#c9cfda}
        a{display:inline-flex;min-height:48px;margin-top:1rem;padding:0 1.5rem;align-items:center;border-radius:8px;background:#fff;color:#0b1220;font-weight:600;text-decoration:none}
        a:hover{background:#f39200;color:#14181f}
        a:focus-visible{outline:2px solid #f39200;outline-offset:3px}
    </style>
</head>
<body><main><h1>@yield('title')</h1><p>@yield('message')</p><p><a href="/">{{ __('errors.back_home') }}</a></p></main></body>
</html>

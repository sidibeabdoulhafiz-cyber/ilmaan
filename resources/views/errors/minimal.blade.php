<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>body{margin:0;font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;background:#f2f4f7;color:#14181f}main{max-width:32rem;padding:2rem;text-align:center}a{display:inline-flex;min-height:48px;align-items:center;color:#1f3a5f;font-weight:600}</style>
</head>
<body><main><h1>@yield('title')</h1><p>@yield('message')</p><p><a href="/">{{ __('errors.back_home') }}</a></p></main></body>
</html>

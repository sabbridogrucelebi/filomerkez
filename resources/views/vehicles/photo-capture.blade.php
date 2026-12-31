<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0b3a75">
    <title>{{ $closed ? 'Fotoğraf çekimi' : "{$config['plate']} fotoğraf çekimi" }}</title>
    @vite($closed ? ['resources/css/photo.css'] : ['resources/css/photo.css', 'resources/js/photo/capture.js'])
</head>
<body>
@if($closed)
    <main class="ph-page ph-closed"><img src="{{ asset('assets/emoji/cross-mark.webp') }}" alt="" width="72" height="72"><h1>Bağlantı açılamadı</h1><p>{{ $closed }}</p></main>
@else
    <div id="photo"><noscript>Fotoğraf çekmek için tarayıcınızda JavaScript açık olmalı.</noscript></div>
    <script type="application/json" id="photo-config">@json($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
@endif
</body>
</html>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="no-referrer">
    <title>KUKA | 店頭価格表示端末</title>
    <link rel="icon" href="{{ asset('images/brand/favicon-32.png') }}">
    @vite('resources/js/signageDevice.tsx')
</head>
<body class="kuka-signage"><div id="signage-device"></div><noscript>JavaScriptを有効にしてください。</noscript></body>
</html>

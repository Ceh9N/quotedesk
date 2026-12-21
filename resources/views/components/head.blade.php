@props(['title'])
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="icon" href="/css/icon.svg" type="image/svg+xml">
    {{-- The fingerprint makes browsers load the new styles after an update. --}}
    <link rel="stylesheet" href="/css/app.css?v={{ substr(md5_file(public_path('css/app.css')), 0, 8) }}">
</head>

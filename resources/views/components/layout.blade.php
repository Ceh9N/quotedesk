@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · QuoteDesk</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="bar"><a href="{{ route('quotes.index') }}">QuoteDesk</a></header>
<main>
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif
    {{ $slot }}
</main>
</body>
</html>

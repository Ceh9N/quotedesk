@props(['title'])
<!DOCTYPE html>
<html lang="en">
<x-head :title="($errors->any() ? 'Error: ' : '').$title.' · QuoteDesk'" />
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="bar"><a href="{{ route('quotes.index') }}"><img src="/css/icon.svg" alt="">QuoteDesk</a></header>
<main id="main" tabindex="-1">
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif
    {{-- The page reloads at the top, far from a refused field further down. --}}
    @if ($errors->any())
        <div class="problems" role="alert">
            <h2>Nothing was saved. Please correct:</h2>
            <ul>
                @foreach ($errors->keys() as $field)
                    <li><a href="#{{ $field }}">{{ $errors->first($field) }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    {{ $slot }}
</main>
</body>
</html>

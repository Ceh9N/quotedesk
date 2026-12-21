{{-- A client must not be pointed to the internal pages. --}}
@php($client = request()->is('q', 'q/*'))
<x-client-layout title="Page not found">
    <div class="sheet empty">
        @if ($client)
            <h1>This link does not work</h1>
            <p>Check that you copied the whole address, or ask the person who sent you the quote for a new link.</p>
        @else
            <h1>Page not found</h1>
            <p>The address may be wrong, or the line was removed.</p>
            <a class="button" href="/quotes">See all quotes</a>
        @endif
    </div>
</x-client-layout>

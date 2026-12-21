<x-layout title="Edit line">
    <p><a href="{{ route('quotes.show', $quote) }}">Back to {{ $quote->number() }}</a></p>
    <h1>Edit line</h1>
    <form class="card" method="post" action="{{ route('quotes.items.update', [$quote, $item]) }}">
        @csrf
        @method('PUT')
        @include('items._fields')
        <button>Save line</button>
    </form>
</x-layout>

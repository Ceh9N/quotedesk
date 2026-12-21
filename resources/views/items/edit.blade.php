<x-layout title="Edit line">
    <p class="back"><a href="{{ route('quotes.show', $quote) }}">Back to {{ $quote->number() }}</a></p>
    <div class="heading"><div><h1>Edit line</h1></div></div>
    <form class="sheet" method="post" action="{{ route('quotes.items.update', [$quote, $item]) }}">
        @csrf
        @method('PUT')
        @include('items._fields')
        <button>Save line</button>
    </form>
</x-layout>

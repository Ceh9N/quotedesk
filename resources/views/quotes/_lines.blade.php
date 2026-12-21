{{-- With $editable, each line also gets its edit and remove controls. --}}
@php($editable ??= false)
<table class="rows lines" role="table" aria-label="Lines">
    <thead role="rowgroup">
        <tr role="row">
            <th role="columnheader">Description</th>
            <th role="columnheader" class="num">Quantity</th>
            <th role="columnheader" class="num">Unit price</th>
            <th role="columnheader" class="num">VAT</th>
            <th role="columnheader" class="num">Amount</th>
            @if ($editable)<th role="columnheader"><span class="hidden">Actions</span></th>@endif
        </tr>
    </thead>
    <tbody role="rowgroup">
    @foreach ($quote->items as $item)
        <tr role="row">
            @include('quotes._line')
            @if ($editable)
                <td role="cell" class="actions"><div>
                    <a href="{{ route('quotes.items.edit', [$quote, $item]) }}" aria-label="Edit {{ $item->description }}">Edit</a>
                    <details class="confirm">
                        <summary aria-label="Remove {{ $item->description }}">Remove</summary>
                        <form method="post" action="{{ route('quotes.items.destroy', [$quote, $item]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="danger">Yes, remove</button>
                        </form>
                    </details>
                </div></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table>

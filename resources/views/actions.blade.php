<a class="button" href="{{ route('drive.edit', [$type, $item->id]) }}" aria-label="Modifier ou partager {{ $item->name }}">Modifier / partager</a>
<form method="post" action="{{ route('drive.trash.store', [$type, $item->id]) }}">
    @csrf
    @method('delete')
    <button class="danger" aria-label="Mettre {{ $item->name }} à la corbeille">Corbeille</button>
</form>

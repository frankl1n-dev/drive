<details class="menu">
    <summary aria-label="Actions pour {{ $item->name }}">@include('drive::icon', ['icon' => 'dots'])</summary>
    <div>
        @if ($kind === 'files')
            <a href="{{ route('drive.download', $item->id) }}">Télécharger</a>
        @endif
        <a href="{{ route('drive.edit', [$kind, $item->id]) }}">Modifier ou partager</a>
        <form method="post" action="{{ route('drive.trash.store', [$kind, $item->id]) }}">
            @csrf
            @method('delete')
            <button class="danger">Mettre à la corbeille</button>
        </form>
    </div>
</details>

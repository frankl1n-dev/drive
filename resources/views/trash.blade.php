@extends('drive::layout')

@section('title', 'Corbeille')

@section('side')
    @include('drive::side')
@endsection

@section('content')
    <div class="head">
        <h1>Corbeille</h1>
        <p class="muted">Restaurez un élément ou supprimez-le définitivement.</p>
    </div>

    @if ($items->isEmpty())
        <div class="empty"><h2>La corbeille est vide</h2></div>
    @else
        <table>
            <thead><tr><th scope="col">Nom</th><th scope="col" class="date">Supprimé le</th><th scope="col"></th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    @php($kind = $item instanceof \Frankl1nDev\Drive\Models\Folder ? 'folders' : 'files')
                    <tr>
                        <td><div class="item">
                            <span class="tile">@include('drive::icon', ['icon' => $kind === 'folders' ? 'folder' : ($item->type() ?? 'file')])</span>
                            <div><strong>{{ $item->name }}</strong></div>
                        </div></td>
                        <td class="date">{{ $item->deleted_at->format('d/m/Y') }}</td>
                        <td><div class="actions">
                            <form method="post" action="{{ route('drive.trash.restore', [$kind, $item->id]) }}">
                                @csrf
                                @method('patch')
                                <button aria-label="Restaurer {{ $item->name }}">Restaurer</button>
                            </form>
                            <form method="post" action="{{ route('drive.trash.delete', [$kind, $item->id]) }}" onsubmit="return confirm('Supprimer définitivement cet élément ?')">
                                @csrf
                                @method('delete')
                                <button class="danger" aria-label="Supprimer définitivement {{ $item->name }}">Supprimer</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($items->isNotEmpty())
        <form style="margin-top: 1rem" method="post" action="{{ route('drive.trash.empty') }}" onsubmit="return confirm('Supprimer définitivement tout le contenu de la corbeille ?')">
            @csrf
            @method('delete')
            <button class="danger">Vider la corbeille</button>
        </form>
    @endif
@endsection

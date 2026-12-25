@extends('drive::layout')

@section('title', 'Corbeille')

@section('nav')
    @include('drive::nav')
@endsection

@section('content')
    <h1>Corbeille</h1>

    <div class="card">
        @if ($items->isEmpty())
            <p class="muted">La corbeille est vide.</p>
        @else
            <ul class="items">
                @foreach ($items as $item)
                    @php($type = $item instanceof \Frankl1nDev\Drive\Models\Folder ? 'folders' : 'files')
                    <li>
                        <span class="name"><span aria-hidden="true">{{ $type === 'folders' ? '📁' : '📄' }}</span> {{ $item->name }}
                            <span class="muted">supprimé le {{ $item->deleted_at->format('d/m/Y') }}</span></span>
                        <form method="post" action="{{ route('drive.trash.restore', [$type, $item->id]) }}">
                            @csrf
                            @method('patch')
                            <button aria-label="Restaurer {{ $item->name }}">Restaurer</button>
                        </form>
                        <form method="post" action="{{ route('drive.trash.delete', [$type, $item->id]) }}" onsubmit="return confirm('Supprimer définitivement cet élément ?')">
                            @csrf
                            @method('delete')
                            <button class="danger" aria-label="Supprimer définitivement {{ $item->name }}">Supprimer définitivement</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($items->isNotEmpty())
        <form method="post" action="{{ route('drive.trash.empty') }}" onsubmit="return confirm('Supprimer définitivement tout le contenu de la corbeille ?')">
            @csrf
            @method('delete')
            <button class="danger">Vider la corbeille</button>
        </form>
    @endif
@endsection

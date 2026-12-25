@extends('drive::layout')

@php($title = $search !== null ? 'Résultats pour « '.$search.' »' : ($folder->name ?? 'Tous les fichiers'))
@php($here = $folder ? route('drive.folder', $folder->id) : route('drive.index'))

@section('title', $title)

@section('side')
    @include('drive::side')
@endsection

@section('content')
    <div class="head">
        @if ($folder && $search === null)
            <nav class="path" aria-label="Chemin">
                <a href="{{ route('drive.index') }}">Tous les fichiers</a>
                @foreach ($ancestors as $parent)
                    / <a href="{{ route('drive.folder', $parent->id) }}">{{ $parent->name }}</a>
                @endforeach
            </nav>
        @endif
        <h1>{{ $title }}</h1>
        @if ($search !== null)
            <p class="muted">Recherche dans tous vos dossiers. <a href="{{ $here }}">Effacer la recherche</a></p>
        @elseif (! $folder)
            <p class="muted">Rangez, retrouvez et partagez vos fichiers.</p>
        @endif
    </div>

    @if ($search === null)
        <div class="cards">
            <details class="card" name="action">
                <summary><span class="tile">@include('drive::icon', ['icon' => 'upload'])</span>@include('drive::icon', ['icon' => 'plus'])<span>Envoyer des fichiers</span></summary>
                <form class="row" method="post" action="{{ route('drive.files.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                    <div class="field">
                        <label for="files">Fichiers à envoyer</label>
                        <input id="files" type="file" name="files[]" multiple required>
                    </div>
                    <button class="primary">Envoyer</button>
                </form>
            </details>
            <details class="card" name="action">
                <summary><span class="tile">@include('drive::icon', ['icon' => 'folder'])</span>@include('drive::icon', ['icon' => 'plus'])<span>Nouveau dossier</span></summary>
                <form class="row" method="post" action="{{ route('drive.folders.store') }}">
                    @csrf
                    <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                    <div class="field">
                        <label for="name">Nom du dossier</label>
                        <input id="name" name="name" maxlength="255" required>
                    </div>
                    <button class="primary">Créer</button>
                </form>
            </details>
        </div>
    @endif

    <div class="bar">
        <nav class="tabs" aria-label="Filtrer par type">
            @foreach (['' => 'Tout', 'documents' => 'Documents', 'spreadsheets' => 'Tableurs', 'pdf' => 'PDF', 'images' => 'Images'] as $key => $label)
                <a href="{{ $here.(($query = http_build_query(array_filter(['q' => $search, 'type' => $key]))) ? '?'.$query : '') }}" @if ($key === (string) $type) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form class="search" role="search" action="{{ $here }}">
            @include('drive::icon', ['icon' => 'search'])
            <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher" aria-label="Rechercher dans tous les dossiers" maxlength="255">
            @if ($type)
                <input type="hidden" name="type" value="{{ $type }}">
            @endif
        </form>
    </div>

    @if (count($folders) + count($files) === 0)
        <div class="empty">
            @if ($search !== null || $type)
                <h2>Aucun résultat</h2>
                <p class="muted">Essayez un autre nom ou un autre type de fichier.</p>
            @else
                <h2>Ce dossier est vide</h2>
                <p class="muted">Envoyez un fichier ou créez un dossier avec les boutons ci-dessus.</p>
            @endif
        </div>
    @else
        <table>
            <thead><tr><th scope="col">Nom</th><th scope="col" class="date">Modifié le</th><th scope="col"></th></tr></thead>
            <tbody>
                @foreach ($folders as $item)
                    <tr>
                        <td><div class="item">
                            <span class="tile">@include('drive::icon', ['icon' => 'folder'])</span>
                            <div><a href="{{ route('drive.folder', $item->id) }}">{{ $item->name }}</a><div class="muted">Dossier</div></div>
                        </div></td>
                        <td class="date">{{ $item->updated_at?->format('d/m/Y') }}</td>
                        <td class="end">@include('drive::actions', ['kind' => 'folders'])</td>
                    </tr>
                @endforeach
                @foreach ($files as $item)
                    <tr>
                        <td><div class="item">
                            <span class="tile">@include('drive::icon', ['icon' => $item->type() ?? 'file'])</span>
                            <div><a href="{{ route('drive.download', $item->id) }}">{{ $item->name }}</a><div class="muted">{{ implode(' · ', array_filter([$item->humanSize(), $item->extension()])) }}</div></div>
                        </div></td>
                        <td class="date">{{ $item->updated_at?->format('d/m/Y') }}</td>
                        <td class="end">@include('drive::actions', ['kind' => 'files'])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($files->hasPages())
        <nav class="pages" aria-label="Pages">
            <span class="muted">Page {{ $files->currentPage() }} sur {{ $files->lastPage() }}</span>
            <span class="actions">
                @if ($files->previousPageUrl())
                    <a class="button" href="{{ $files->previousPageUrl() }}">Précédente</a>
                @endif
                @if ($files->nextPageUrl())
                    <a class="button" href="{{ $files->nextPageUrl() }}">Suivante</a>
                @endif
            </span>
        </nav>
    @endif
@endsection

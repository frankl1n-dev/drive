@extends('drive::layout')

@section('title', $folder->name ?? 'Mes fichiers')

@section('nav')
    @include('drive::nav')
@endsection

@section('content')
    @if ($folder)
        <nav class="path" aria-label="Chemin">
            <a href="{{ route('drive.index') }}">Mes fichiers</a>
            @foreach ($ancestors as $parent)
                / <a href="{{ route('drive.folder', $parent->id) }}">{{ $parent->name }}</a>
            @endforeach
        </nav>
    @endif
    <h1>{{ $folder->name ?? 'Mes fichiers' }}</h1>

    <div class="tools">
        <form class="card row" method="post" action="{{ route('drive.files.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
            <div class="field">
                <label for="files">Envoyer des fichiers</label>
                <input id="files" type="file" name="files[]" multiple required>
            </div>
            <button class="primary">Envoyer</button>
        </form>
        <form class="card row" method="post" action="{{ route('drive.folders.store') }}">
            @csrf
            <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
            <div class="field">
                <label for="name">Nouveau dossier</label>
                <input id="name" name="name" maxlength="255" required>
            </div>
            <button>Créer</button>
        </form>
    </div>

    <div class="card">
        @if ($folders->isEmpty() && $files->isEmpty())
            <p class="muted">Ce dossier est vide. Envoyez un fichier ou créez un dossier.</p>
        @else
            <ul class="items">
                @foreach ($folders as $item)
                    <li>
                        <span class="name"><span aria-hidden="true">📁</span> <a href="{{ route('drive.folder', $item->id) }}">{{ $item->name }}</a></span>
                        @include('drive::actions', ['type' => 'folders'])
                    </li>
                @endforeach
                @foreach ($files as $item)
                    <li>
                        <span class="name"><span aria-hidden="true">📄</span> <a href="{{ route('drive.download', $item->id) }}">{{ $item->name }}</a>
                            <span class="muted">{{ $item->humanSize() }}</span></span>
                        @include('drive::actions', ['type' => 'files'])
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection

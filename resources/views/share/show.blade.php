@extends('drive::layout')

@section('title', $item->name)

@section('content')
    @if ($ancestors)
        <nav class="path" aria-label="Chemin">
            @foreach ($ancestors as $parent)
                <a href="{{ route('drive.share.folder', [$share->token, $parent->id]) }}">{{ $parent->name }}</a> /
            @endforeach
        </nav>
    @endif
    <h1>{{ $item->name }}</h1>

    <div class="card">
        <ul class="items">
            @foreach ($folders as $folder)
                <li><span class="name"><span aria-hidden="true">📁</span> <a href="{{ route('drive.share.folder', [$share->token, $folder->id]) }}">{{ $folder->name }}</a></span></li>
            @endforeach
            @foreach ($files as $file)
                <li>
                    <span class="name"><span aria-hidden="true">📄</span> {{ $file->name }} <span class="muted">{{ $file->humanSize() }}</span></span>
                    <a class="button" href="{{ route('drive.share.download', [$share->token, $file->id]) }}" aria-label="Télécharger {{ $file->name }}">Télécharger</a>
                </li>
            @endforeach
        </ul>
        @if (count($folders) + count($files) === 0)
            <p class="muted">Ce dossier est vide.</p>
        @endif
    </div>
@endsection

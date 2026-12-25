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
    <div class="head"><h1>{{ $item->name }}</h1></div>

    @if (count($folders) + count($files) === 0)
        <div class="empty"><h2>Ce dossier est vide</h2></div>
    @else
        <table>
            <thead><tr><th scope="col">Nom</th><th scope="col"></th></tr></thead>
            <tbody>
                @foreach ($folders as $folder)
                    <tr>
                        <td><div class="item">
                            <span class="tile">@include('drive::icon', ['icon' => 'folder'])</span>
                            <div><a href="{{ route('drive.share.folder', [$share->token, $folder->id]) }}">{{ $folder->name }}</a><div class="muted">Dossier</div></div>
                        </div></td>
                        <td></td>
                    </tr>
                @endforeach
                @foreach ($files as $file)
                    <tr>
                        <td><div class="item">
                            <span class="tile">@include('drive::icon', ['icon' => $file->type() ?? 'file'])</span>
                            <div><strong>{{ $file->name }}</strong><div class="muted">{{ implode(' · ', array_filter([$file->humanSize(), $file->extension()])) }}</div></div>
                        </div></td>
                        <td class="end"><a class="button" href="{{ route('drive.share.download', [$share->token, $file->id]) }}" aria-label="Télécharger {{ $file->name }}">Télécharger</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection

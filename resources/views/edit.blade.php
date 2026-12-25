@extends('drive::layout')

@section('title', $item->name)

@section('side')
    @include('drive::side')
@endsection

@section('content')
    <div class="head">
        <div class="path"><a href="{{ $item->folder_id ? route('drive.folder', $item->folder_id) : route('drive.index') }}">← Retour au dossier</a></div>
        <h1>{{ $item->name }}</h1>
    </div>

    <div class="cards">
        <form class="card row" method="post" action="{{ route('drive.rename', [$type, $item->id]) }}">
            @csrf
            @method('patch')
            <div class="field">
                <label for="name">Nom</label>
                <input id="name" name="name" value="{{ $item->name }}" maxlength="255" required>
            </div>
            <button>Renommer</button>
        </form>
        <form class="card row" method="post" action="{{ route('drive.move', [$type, $item->id]) }}">
            @csrf
            @method('patch')
            <div class="field">
                <label for="folder_id">Emplacement</label>
                <select id="folder_id" name="folder_id">
                    <option value="">Tous les fichiers (racine)</option>
                    @foreach ($paths as $id => $path)
                        <option value="{{ $id }}" @selected($id === $item->folder_id)>{{ $path }}</option>
                    @endforeach
                </select>
            </div>
            <button>Déplacer</button>
        </form>
    </div>

    @if (Route::has('drive.share.show'))
        <section class="card">
            <h2>Partager par lien</h2>
            <p class="muted" style="margin-bottom: 1rem">Toute personne qui a le lien peut {{ $type === 'folders' ? 'voir et télécharger le contenu du dossier, y compris ce que vous y ajouterez' : 'télécharger ce fichier' }}.</p>
            <form class="row" method="post" action="{{ route('drive.share', [$type, $item->id]) }}">
                @csrf
                <div class="field">
                    <label for="expires_at">Valable jusqu'au (facultatif)</label>
                    <input id="expires_at" type="date" name="expires_at" min="{{ now()->toDateString() }}">
                </div>
                <div class="field">
                    <label for="password">Mot de passe (facultatif)</label>
                    <input id="password" type="password" name="password" minlength="6" autocomplete="new-password">
                </div>
                <button class="primary">Créer un lien</button>
            </form>

            @if ($shares->isNotEmpty())
                <ul class="links">
                    @foreach ($shares as $share)
                        <li>
                            <div>
                                <input readonly value="{{ $share->url() }}" aria-label="Adresse du lien {{ $loop->iteration }}" onfocus="this.select()">
                                <span class="muted">
                                    @if ($share->hasExpired())
                                        Expiré le {{ $share->expires_at->format('d/m/Y') }}
                                    @elseif ($share->expires_at)
                                        Valable jusqu'au {{ $share->expires_at->format('d/m/Y') }}
                                    @else
                                        Sans expiration
                                    @endif
                                    {{ $share->password ? '· protégé par mot de passe' : '' }}
                                </span>
                            </div>
                            <form method="post" action="{{ route('drive.shares.delete', $share->id) }}">
                                @csrf
                                @method('delete')
                                <button class="danger" aria-label="Supprimer le lien {{ $loop->iteration }}">Supprimer le lien</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection

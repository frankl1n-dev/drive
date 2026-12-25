@extends('drive::layout')

@section('title', 'Lien protégé')

@section('content')
    <h1>Ce lien est protégé</h1>
    <form class="card row" method="post" action="{{ route('drive.share.unlock', $share->token) }}">
        @csrf
        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" type="password" name="password" autocomplete="off" required autofocus>
        </div>
        <button class="primary">Ouvrir</button>
    </form>
@endsection

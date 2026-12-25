@extends('drive::layout')

@section('title', 'Lien protégé')

@section('content')
    <div class="head">
        <h1>Ce lien est protégé</h1>
        <p class="muted">Saisissez le mot de passe que l'on vous a donné.</p>
    </div>
    <form class="row" method="post" action="{{ route('drive.share.unlock', $share->token) }}">
        @csrf
        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" type="password" name="password" autocomplete="off" required autofocus>
        </div>
        <button class="primary">Ouvrir</button>
    </form>
@endsection

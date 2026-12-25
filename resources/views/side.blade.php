<div class="brand">@include('drive::icon', ['icon' => 'folder']) Drive</div>
<nav aria-label="Navigation principale">
    <a href="{{ route('drive.index') }}" @if (Route::is('drive.index')) aria-current="page" @endif>@include('drive::icon', ['icon' => 'file'])<span>Tous les fichiers</span></a>
    <a href="{{ route('drive.trash') }}" @if (Route::is('drive.trash')) aria-current="page" @endif>@include('drive::icon', ['icon' => 'trash'])<span>Corbeille</span></a>
</nav>
@if ($tree)
    <h2 id="dossiers">Dossiers</h2>
    <nav class="tree" aria-labelledby="dossiers">
        @foreach ($tree as $node)
            <a href="{{ route('drive.folder', $node['folder']->id) }}" style="margin-left: {{ min($node['depth'], 6) * .9 }}rem" title="{{ $node['folder']->name }}"
                @class(['open' => $node['open']]) @if ($node['folder']->id === $currentId) aria-current="page" @endif>@include('drive::icon', ['icon' => 'chevron'])<span>{{ $node['folder']->name }}</span></a>
        @endforeach
    </nav>
@endif
@if ($name = auth()->user()?->getAttribute('name'))
    <div class="user"><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 2)) }}</span>{{ $name }}</div>
@endif

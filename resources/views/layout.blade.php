<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    {{-- L'adresse d'un partage est secrète : elle ne doit pas être transmise à d'autres sites. --}}
    <meta name="referrer" content="same-origin">
    <title>@yield('title', 'Mes fichiers')</title>
    <style>
        :root { color-scheme: light dark; --bg: #f6f7f9; --card: #fff; --text: #1c2430; --muted: #5b6675; --line: #dde2e9; --accent: #1f5fd0; --on-accent: #fff; --danger: #b3261e; --ok: #e3f4e8; --ko: #fdeceb; }
        @media (prefers-color-scheme: dark) { :root { --bg: #14181f; --card: #1d232c; --text: #e8ecf2; --muted: #a3aebd; --line: #343d4a; --accent: #8ab4ff; --on-accent: #10203c; --danger: #ff9d95; --ok: #1d3a27; --ko: #45211f; } }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.5 system-ui, sans-serif; }
        main, header > div { max-width: 60rem; margin: 0 auto; padding: 1rem; }
        header { background: var(--card); border-bottom: 1px solid var(--line); }
        header > div { display: flex; gap: 1.5rem; align-items: center; }
        header strong { margin-right: auto; }
        h1 { font-size: 1.5rem; margin: .5rem 0 1rem; overflow-wrap: anywhere; }
        h2 { font-size: 1.1rem; margin: 0 0 .75rem; }
        a { color: var(--accent); }
        :focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: .6rem; padding: 1rem; margin-bottom: 1rem; }
        .tools { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem; }
        .row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: end; }
        .field { flex: 1 1 11rem; min-width: 0; }
        label { display: block; font-size: .9rem; color: var(--muted); margin-bottom: .2rem; }
        input, select, button, .button { font: inherit; min-height: 2.6rem; padding: .4rem .8rem; border-radius: .4rem; border: 1px solid var(--line); background: var(--card); color: var(--text); }
        input, select { width: 100%; border-color: var(--muted); }
        button, .button { display: inline-flex; align-items: center; cursor: pointer; text-decoration: none; }
        button:hover, .button:hover { border-color: var(--accent); }
        .primary { background: var(--accent); border-color: var(--accent); color: var(--on-accent); }
        .danger { color: var(--danger); }
        ul.items { list-style: none; margin: 0; padding: 0; }
        ul.items li { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding: .6rem 0; border-top: 1px solid var(--line); }
        ul.items li:first-child { border-top: 0; }
        .name { flex: 1 1 14rem; min-width: 0; overflow-wrap: anywhere; }
        .muted { color: var(--muted); font-size: .9rem; }
        .notice { padding: .7rem 1rem; border-radius: .4rem; margin-bottom: 1rem; background: var(--ok); }
        .notice.error { background: var(--ko); }
        nav.path { overflow-wrap: anywhere; }
    </style>
</head>
<body>
    @hasSection('nav')
        <header><div>@yield('nav')</div></header>
    @endif
    <main>
        @if (session('drive_status'))
            <p class="notice" role="status">{{ session('drive_status') }}</p>
        @endif
        @if ($errors->any())
            <div class="notice error" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>

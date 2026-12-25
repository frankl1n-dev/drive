<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    {{-- L'adresse d'un partage est secrète : elle ne doit pas être transmise à d'autres sites. --}}
    <meta name="referrer" content="same-origin">
    <title>@yield('title', 'Tous les fichiers')</title>
    <style>
        :root { color-scheme: light dark; --side: #fafafa; --bg: #fff; --hover: #f5f5f5; --text: #181d27; --muted: #5d6472; --line: #e4e6ea; --field: #8b919d; --primary: #181d27; --on-primary: #fff; --focus: #3b6fe0; --danger: #b42318; --ok: #e8f6ed; --ko: #fdecea; --shadow: 0 1px 2px rgb(10 13 18 / .06); }
        @media (prefers-color-scheme: dark) { :root { --side: #0e1116; --bg: #15191f; --hover: #20262e; --text: #f0f2f5; --muted: #a2a9b5; --line: #2b323c; --field: #747d8b; --primary: #f0f2f5; --on-primary: #15191f; --focus: #8ab0ff; --danger: #ff9a90; --ok: #183524; --ko: #44201d; } }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--side); color: var(--text); font: 14px/1.45 Inter, system-ui, sans-serif; }
        a { color: inherit; }
        :focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
        h1 { font-size: 1.3rem; line-height: 1.3; margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        h2 { font-size: 1rem; margin: 0; font-weight: 600; }
        p { margin: .25rem 0; }
        .icon { width: 1.15rem; height: 1.15rem; flex: none; display: block; }
        .muted { color: var(--muted); }
        .danger { color: var(--danger); }

        .app { display: grid; grid-template-columns: 16rem minmax(0, 1fr); min-height: 100vh; }
        .side { padding: 1.25rem .75rem; display: flex; flex-direction: column; gap: .15rem; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        .brand { display: flex; align-items: center; gap: .5rem; font-weight: 600; font-size: 1rem; padding: 0 .6rem 1rem; }
        .side a { display: flex; align-items: center; gap: .55rem; min-height: 2.25rem; padding: .3rem .6rem; border-radius: .4rem; text-decoration: none; color: var(--muted); font-weight: 500; }
        .side a span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .side a:hover, .side a[aria-current] { background: var(--hover); color: var(--text); }
        .side h2 { font-size: .75rem; color: var(--muted); padding: 1.25rem .6rem .35rem; }
        .side .tree .icon { width: .85rem; height: .85rem; }
        .side .open .icon { transform: rotate(90deg); }
        .user { margin-top: auto; padding: 1rem .6rem 0; display: flex; align-items: center; gap: .6rem; font-weight: 500; overflow-wrap: anywhere; }
        .avatar { width: 2.1rem; height: 2.1rem; border-radius: .5rem; display: grid; place-items: center; border: 1px solid var(--line); background: var(--bg); font-size: .8rem; flex: none; }

        main { background: var(--bg); border: 1px solid var(--line); border-radius: .9rem; margin: .5rem .5rem .5rem 0; padding: 1.75rem; min-width: 0; }
        main.public { max-width: 56rem; margin: 2.5rem auto; }
        .head { margin-bottom: 1.25rem; }
        .path { color: var(--muted); margin-bottom: .35rem; overflow-wrap: anywhere; }
        .path a { text-decoration: none; } .path a:hover { text-decoration: underline; color: var(--text); }

        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr)); gap: .9rem; margin-bottom: 1.75rem; align-items: start; }
        .card { border: 1px solid var(--line); border-radius: .7rem; padding: 1rem; box-shadow: var(--shadow); min-width: 0; }
        .cards .card h2 { margin-bottom: .75rem; }
        summary { list-style: none; cursor: pointer; } summary::-webkit-details-marker { display: none; }
        details.card { padding: 0; }
        details.card > summary { padding: 1rem; border-radius: .7rem; display: grid; grid-template-columns: 1fr auto; gap: .8rem; font-weight: 600; }
        details.card > summary:hover { background: var(--hover); }
        details.card[open] > summary > .icon { transform: rotate(45deg); }
        details.card > form { padding: 0 1rem 1rem; }
        .tile { width: 2.25rem; height: 2.25rem; border: 1px solid var(--line); border-radius: .5rem; display: grid; place-items: center; background: var(--bg); flex: none; }

        .row { display: flex; flex-wrap: wrap; gap: .6rem; align-items: end; }
        .field { flex: 1 1 11rem; min-width: 0; }
        label { display: block; font-weight: 500; margin-bottom: .3rem; }
        input, select, button, .button { font: inherit; min-height: 2.5rem; padding: .4rem .8rem; border-radius: .5rem; border: 1px solid var(--line); background: var(--bg); color: var(--text); box-shadow: var(--shadow); }
        input, select { width: 100%; border-color: var(--field); }
        button, .button { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; cursor: pointer; text-decoration: none; font-weight: 600; }
        button:hover, .button:hover { background: var(--hover); }
        button.primary { background: var(--primary); border-color: var(--primary); color: var(--on-primary); } button.primary:hover { opacity: .88; }
        button.danger { color: var(--danger); }

        .bar { display: flex; flex-wrap: wrap; gap: .8rem; justify-content: space-between; margin: .9rem 0; }
        .tabs { display: flex; border: 1px solid var(--line); border-radius: .55rem; background: var(--side); overflow-x: auto; max-width: 100%; }
        .tabs a { padding: .55rem .8rem; text-decoration: none; color: var(--muted); font-weight: 600; white-space: nowrap; border-radius: .5rem; outline-offset: -2px; }
        .tabs a:hover { color: var(--text); } .tabs a[aria-current] { background: var(--bg); color: var(--text); box-shadow: 0 0 0 1px var(--line), var(--shadow); }
        .search { position: relative; flex: 0 1 18rem; } .search .icon { position: absolute; left: .7rem; top: .7rem; color: var(--muted); pointer-events: none; } .search input { padding-left: 2.3rem; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: .8rem; font-weight: 500; color: var(--muted); padding: .6rem .5rem; }
        td { padding: .75rem .5rem; } tr { border-bottom: 1px solid var(--line); } tbody tr:hover { background: var(--hover); }
        td.date, th.date { white-space: nowrap; width: 8rem; color: var(--muted); } td.end { width: 1%; white-space: nowrap; }
        .item { display: flex; align-items: center; gap: .75rem; }
        .item > div { min-width: 0; overflow-wrap: anywhere; }
        .item a { font-weight: 600; text-decoration: none; } .item a:hover { text-decoration: underline; }
        .actions { display: flex; gap: .5rem; flex-wrap: wrap; justify-content: end; }
        .menu { position: relative; }
        .menu > summary { width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: .5rem; color: var(--muted); }
        .menu > summary:hover, .menu[open] > summary { background: var(--hover); color: var(--text); }
        .menu > div { position: absolute; right: 0; top: 100%; z-index: 2; width: 13rem; padding: .3rem; background: var(--bg); border: 1px solid var(--line); border-radius: .6rem; box-shadow: 0 8px 20px rgb(10 13 18 / .16); }
        .menu > div a, .menu > div button { display: flex; justify-content: start; width: 100%; min-height: 2.4rem; padding: .4rem .6rem; border: 0; box-shadow: none; background: none; font-weight: 500; text-decoration: none; align-items: center; border-radius: .4rem; }
        .menu > div a:hover, .menu > div button:hover { background: var(--hover); }
        .empty { text-align: center; padding: 3rem 1rem; }
        .pages { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; }
        .notice { padding: .7rem 1rem; border-radius: .5rem; margin-bottom: 1rem; background: var(--ok); } .notice.error { background: var(--ko); }
        ul.links { list-style: none; margin: 1.25rem 0 0; padding: 0; }
        ul.links li { display: flex; flex-wrap: wrap; gap: .6rem; padding: .9rem 0 0; } ul.links li > div { flex: 1 1 14rem; min-width: 0; }

        @media (max-width: 48rem) {
            .app { display: block; }
            .side { position: static; height: auto; padding: .75rem; } .brand { padding-bottom: .5rem; }
            .side .tree, .side h2, .user { display: none; } .side nav { display: flex; gap: .25rem; }
            main, main.public { margin: 0; border-width: 1px 0 0; border-radius: .9rem .9rem 0 0; padding: 1.1rem; }
            td.date, th.date { display: none; } .search { flex: 1 1 100%; } td { padding-left: 0; padding-right: 0; }
            .cards { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @hasSection('side')
        <div class="app">
            <aside class="side">@yield('side')</aside>
            <main>
    @else
        <main class="public">
    @endif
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
    @hasSection('side')
        </div>
        <script>
            // Referme le menu ouvert avec un clic à l'extérieur ou la touche Échap.
            const closeMenus = (except) => document.querySelectorAll('.menu[open]').forEach((menu) => { if (menu !== except) menu.open = false; });
            document.addEventListener('click', (event) => closeMenus(event.target.closest('.menu')));
            document.addEventListener('keydown', (event) => {
                const menu = document.querySelector('.menu[open]');
                if (event.key === 'Escape' && menu) { menu.open = false; menu.querySelector('summary').focus(); }
            });
        </script>
    @endif
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('titre', 'Notes pas disgracieuses')</title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/notes.css') }}">
    <script>
        /* Thème choisi (ou celui du système), appliqué avant l'affichage pour éviter un flash */
        (() => {
            let t = null;
            try { t = localStorage.getItem('theme'); } catch {}
            document.documentElement.dataset.theme = t || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        })();
    </script>
</head>
<body>
<header class="band">
    <div class="wrap">
        <button type="button" class="theme" data-theme-toggle aria-label="Changer de thème" title="Changer de thème">
            <svg class="soleil" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg>
            <svg class="lune" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/></svg>
        </button>
        <h1>Notes pas disgracieuses</h1>
        @if ($etudiant)
        <p class="sub">
            {{ $nbReleves }} relevés ·
            @if ($derniereSync)
                mis à jour le {{ $derniereSync->fin->timezone(config('app.timezone'))->locale('fr')->isoFormat('D MMMM YYYY [à] HH:mm') }}
            @else
                pas encore synchronisé avec Seafile
            @endif
        </p>
        @yield('filtres')
        <nav class="tabs">
            <a href="{{ route('promotion') }}" @if (request()->routeIs('promotion')) aria-current="page" @endif>Statistiques de la promo</a>
            <a href="{{ route('releve') }}" @if (request()->routeIs('releve')) aria-current="page" @endif>Mon relevé</a>
            <form method="post" action="{{ route('deconnexion') }}" class="sortie">
                @csrf
                <button type="submit" title="Connecté avec {{ $etudiant }}">Se déconnecter</button>
            </form>
        </nav>
        @else
        <p class="sub">Statistiques et relevés de notes, réservés aux étudiants.</p>
        <div class="tabs-vide"></div>
        @endif
    </div>
</header>

<main class="band"><div class="wrap">
    @yield('contenu')
</div></main>

<footer class="band"><div class="wrap">
    Statistiques calculées sur les relevés disponibles. Les rangs officiels viennent des relevés ZGestion (par semestre).
    Notes provisoires, sans valeur légale.
</div></footer>

<script src="{{ asset('js/notes.js') }}" defer></script>
</body>
</html>

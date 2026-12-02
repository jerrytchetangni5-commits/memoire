@php
    $utilisateur = auth()->user();
    $estConnecte = $utilisateur !== null;
    $estEtudiant = $utilisateur?->role === 'etudiant';
    $estPersonnel = in_array($utilisateur?->role, ['admin', 'responsable'], true);
    $notificationsNonLues = $estEtudiant ? auth()->user()->unreadNotifications()->count() : 0;

    $liens = [
        ['route' => 'public.catalogue.index', 'actif' => ['public.catalogue.*', 'etudiant.catalogue.*'], 'icone' => 'book-open', 'texte' => 'Catalogue'],
    ];

    if ($estEtudiant) {
        $liens = array_merge($liens, [
            ['route' => 'etudiant.depots.index', 'actif' => ['etudiant.depots.index', 'etudiant.depots.show'], 'icone' => 'file-text', 'texte' => 'Mes dépôts'],
            ['route' => 'etudiant.depots.create', 'actif' => ['etudiant.depots.create'], 'icone' => 'upload', 'texte' => 'Déposer un mémoire'],
            ['route' => 'etudiant.favoris.index', 'actif' => ['etudiant.favoris.*'], 'icone' => 'heart', 'texte' => 'Favoris'],
            ['route' => 'etudiant.historique', 'actif' => ['etudiant.historique'], 'icone' => 'history', 'texte' => 'Historique'],
        ]);
    } elseif ($estPersonnel) {
        $liens[] = [
            'route' => $utilisateur->role === 'admin' ? 'admin.dashboard' : 'responsable.dashboard',
            'actif' => [$utilisateur->role === 'admin' ? 'admin.*' : 'responsable.*'],
            'icone' => 'log-in',
            'texte' => $utilisateur->role === 'admin' ? 'Administration' : 'Espace responsable',
        ];
    }

    if ($estEtudiant) {
        $liens[] = ['route' => 'etudiant.notifications.index', 'actif' => ['etudiant.notifications.*'], 'icone' => 'bell', 'texte' => 'Notifications'];
    }

    $classeLien = 'flex items-center gap-2 whitespace-nowrap rounded-lg px-2 text-sm font-medium transition-colors duration-200';
    $classeBouton = 'flex items-center gap-2 rounded-lg bg-[color:var(--color-primary)] px-4 text-sm font-medium text-white transition-colors duration-200 hover:bg-[color:var(--color-primary-hover)]';
    $routeDeconnexion = $estPersonnel ? 'admin.logout' : 'logout';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Bibliothèque des mémoires ENEAM</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-slate-50 text-slate-900 antialiased">
    <a href="#contenu" class="sr-only rounded-lg bg-white px-4 py-3 text-sm font-medium text-slate-900 focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50">
        Aller au contenu
    </a>

    <header class="relative border-b border-slate-300 bg-white">
        <div class="flex min-h-16 w-full items-center justify-between gap-2 px-2 py-2 sm:h-16 sm:gap-4 sm:py-0 sm:pr-6">
            <a href="{{ route('public.catalogue.index') }}" class="flex min-w-0 items-center gap-2 rounded-lg 2xl:whitespace-nowrap">
                <img src="{{ asset('image/eneamlogo.jpg') }}" alt="" width="48" height="48" class="h-9 w-9 shrink-0 object-contain sm:h-12 sm:w-12">
                <span class="hidden text-sm font-medium tracking-wide text-slate-600 sm:inline">ENEAM</span>
                <span class="truncate font-heading text-lg font-semibold text-[color:var(--color-primary)] sm:hidden">Mémoires</span>
                <span class="hidden font-heading text-xl font-semibold text-[color:var(--color-primary)] sm:inline">Bibliothèque des mémoires</span>
            </a>

            {{-- La navigation étudiante reste repliée tant que tous les liens ne tiennent pas sur une ligne. --}}
            <nav aria-label="Navigation principale" class="{{ $estEtudiant ? 'hidden 2xl:flex' : ($estPersonnel ? 'hidden xl:flex' : 'hidden md:flex') }} items-center gap-1">
                @foreach ($liens as $lien)
                    @php $actif = request()->routeIs(...$lien['actif']); @endphp
                    <a
                        href="{{ route($lien['route']) }}"
                        @if ($actif) aria-current="page" @endif
                        class="{{ $classeLien }} h-11 {{ $actif ? 'bg-slate-100 font-semibold text-[color:var(--color-primary)]' : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <x-icone :name="$lien['icone']" class="size-5" />
                        {{ $lien['texte'] }}
                        @if ($lien['route'] === 'etudiant.notifications.index' && $notificationsNonLues > 0)
                            <span aria-label="{{ $notificationsNonLues }} notifications non lues" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">
                                {{ $notificationsNonLues }}
                            </span>
                        @endif
                    </a>
                @endforeach

                @if ($estConnecte)
                    {{-- Action sensible séparée de la navigation --}}
                    <form method="POST" action="{{ route($routeDeconnexion) }}" class="ml-2 border-l border-slate-300 pl-2">
                        @csrf
                        <button type="submit" class="{{ $classeLien }} h-11 cursor-pointer text-slate-700 hover:bg-slate-100">
                            <x-icone name="log-out" class="size-5" />
                            Déconnexion
                        </button>
                    </form>
                @else
                    <div class="ml-3 flex items-center gap-2 border-l border-slate-300 pl-3">
                        <a href="{{ route('login') }}" class="{{ $classeLien }} h-11 text-slate-700 hover:bg-slate-100">
                            <x-icone name="log-in" class="size-5" />
                            Se connecter
                        </a>
                        <a href="{{ route('register') }}" class="{{ $classeBouton }} h-11">
                            <x-icone name="user-plus" class="size-5" />
                            S’inscrire
                        </a>
                    </div>
                @endif
            </nav>

            {{-- Menu replié sur petits écrans (sans JavaScript : <details>) --}}
            <details id="menu-mobile" class="group {{ $estEtudiant ? '2xl:hidden' : ($estPersonnel ? 'xl:hidden' : 'md:hidden') }}">
                <summary class="flex h-11 cursor-pointer list-none items-center gap-1 rounded-lg border border-slate-500 px-2 text-xs font-medium text-slate-800 sm:gap-2 sm:px-3 sm:text-sm [&::-webkit-details-marker]:hidden">
                    <x-icone name="menu" class="size-4 group-open:hidden sm:size-5" />
                    <x-icone name="x" class="hidden size-4 group-open:block sm:size-5" />
                    Menu
                </summary>

                <div class="absolute inset-x-0 top-full z-20 border-b border-slate-300 bg-white shadow-sm">
                    <nav aria-label="Navigation principale mobile" class="mx-auto max-w-6xl space-y-1 p-3">
                        @foreach ($liens as $lien)
                            @php $actif = request()->routeIs(...$lien['actif']); @endphp
                            <a
                                href="{{ route($lien['route']) }}"
                                @if ($actif) aria-current="page" @endif
                                class="{{ $classeLien }} h-12 {{ $actif ? 'bg-slate-100 font-semibold text-[color:var(--color-primary)]' : 'text-slate-700 hover:bg-slate-100' }}"
                            >
                                <x-icone :name="$lien['icone']" class="size-5" />
                                {{ $lien['texte'] }}
                                @if ($lien['route'] === 'etudiant.notifications.index' && $notificationsNonLues > 0)
                                    <span aria-label="{{ $notificationsNonLues }} notifications non lues" class="ml-auto rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">
                                        {{ $notificationsNonLues }}
                                    </span>
                                @endif
                            </a>
                        @endforeach

                        @if ($estConnecte)
                            <form method="POST" action="{{ route($routeDeconnexion) }}" class="mt-2 border-t border-slate-300 pt-2">
                                @csrf
                                <button type="submit" class="{{ $classeLien }} h-12 w-full cursor-pointer text-slate-700 hover:bg-slate-100">
                                    <x-icone name="log-out" class="size-5" />
                                    Déconnexion
                                </button>
                            </form>
                        @else
                            <div class="mt-2 space-y-1 border-t border-slate-300 pt-2">
                                <a href="{{ route('login') }}" class="{{ $classeLien }} h-12 text-slate-700 hover:bg-slate-100">
                                    <x-icone name="log-in" class="size-5" />
                                    Se connecter
                                </a>
                                <a href="{{ route('register') }}" class="{{ $classeBouton }} h-12 justify-center">
                                    <x-icone name="user-plus" class="size-5" />
                                    S’inscrire
                                </a>
                            </div>
                        @endif
                    </nav>
                </div>
            </details>
        </div>
    </header>

    <main id="contenu" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:py-10">
        @if (session()->has('etudiant_salutation'))
            <p class="mb-6 text-lg font-medium text-slate-700">Salut, {{ session()->pull('etudiant_salutation') }} !</p>
        @endif
        @if (session('status'))
            <div class="mb-6">
                <x-alert type="success">{{ session('status') }}</x-alert>
            </div>
        @endif

        @if (session('avertissement'))
            <div role="alert" class="mb-6 flex gap-3 rounded-lg border border-amber-500 bg-amber-50 p-4 text-amber-900">
                <x-icone name="triangle-alert" class="mt-0.5 size-5" />
                <p>{{ session('avertissement') }}</p>
            </div>
        @endif

        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-heading text-3xl font-semibold text-slate-900 sm:text-4xl">@yield('heading')</h1>
                @hasSection('subtitle')
                    <p class="mt-2 max-w-prose text-slate-600">@yield('subtitle')</p>
                @endif
            </div>
            @hasSection('actions')
                <div class="shrink-0">@yield('actions')</div>
            @endif
        </div>

        @yield('content')
    </main>

    <footer class="border-t border-slate-300 py-6 text-center text-sm text-slate-600">
        ENEAM · Bibliothèque numérique des mémoires
    </footer>

    <script>
        // 1. Met le focus sur le premier champ en erreur
        document.querySelector('[aria-invalid="true"]')?.focus();

        // 2. Désactive le bouton pendant l'envoi pour éviter les doubles clics
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var button = form.querySelector('button[type="submit"][data-loading]');
                if (button) {
                    button.disabled = true;
                    button.textContent = button.dataset.loading;
                }
            });
        });

        // 3. Échap referme le menu mobile et rend le focus au bouton
        document.addEventListener('keydown', function (event) {
            var menu = document.getElementById('menu-mobile');
            if (event.key === 'Escape' && menu && menu.open) {
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

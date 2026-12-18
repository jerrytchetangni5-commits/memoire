@extends('layouts.etudiant')

@php
    $etudiant = $memoire->etudiant;
    $prenomAuteur = $memoire->auteur_prenom ?: ($etudiant?->prenom ?? '');
    $nomAuteur = $memoire->auteur_nom ?: ($etudiant?->nom ?? '');
    $auteur = trim($prenomAuteur.' '.$nomAuteur);
    $autres = trim((string) $memoire->autres_auteurs, " ,;");
    $motsCles = collect(preg_split('/[,;]+/', (string) $memoire->mots_cles))->map(fn ($m) => trim($m))->filter()->values();
    $nbLectures = (int) $memoire->lectures_count;
    $prixAffiche = number_format($prix, 0, ',', ' ').' '.$devise;
    $champ = 'h-12 w-full rounded-lg border border-slate-500 bg-white px-3 text-base text-slate-900';
    $estEtudiant = auth()->user()?->role === 'etudiant';
@endphp

@section('title', $memoire->titre)
@section('heading', $memoire->titre)
@section('subtitle', trim(($auteur !== '' ? 'Par '.$auteur : '').($autres !== '' ? ($auteur !== '' ? ', avec ' : 'Avec ').$autres : '')))

@section('actions')
    <a href="{{ route('public.catalogue.index') }}" class="inline-flex h-12 items-center gap-2 rounded-lg border border-slate-500 bg-white px-5 text-base font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50">
        <x-icone name="arrow-left" class="size-5" />
        Retour au catalogue
    </a>
@endsection

@section('content')
    <div class="grid gap-8 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <aside class="space-y-6">
            @if ($acces || auth()->check())
                <div class="space-y-3 rounded-xl border border-slate-300 bg-white p-5">
                    @if ($acces && $acces->peutTelecharger)
                        <a href="{{ route('public.memoires.telechargement', $memoire) }}" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-[color:var(--color-primary)] px-4 text-base font-medium text-white transition-colors duration-200 hover:bg-[color:var(--color-primary-hover)]">
                            <x-icone name="download" class="size-5" />
                            Télécharger le PDF
                        </a>
                    @elseif ($acces)
                        <p class="text-sm text-slate-700">
                            Le téléchargement est réservé aux étudiants connectés de l’ENEAM. Vous pouvez lire ce mémoire en ligne.
                        </p>
                    @endif

                    @if ($estEtudiant)
                        @if ($estFavori)
                            <form method="POST" action="{{ route('etudiant.favoris.destroy', $memoire) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-500 bg-white px-4 text-base font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50">
                                    <x-icone name="heart" class="size-5 fill-current" />
                                    Retirer des favoris
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('etudiant.favoris.store') }}">
                                @csrf
                                <input type="hidden" name="memoire_id" value="{{ $memoire->id }}">
                                <button type="submit" class="inline-flex h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-500 bg-white px-4 text-base font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50">
                                    <x-icone name="heart" class="size-5" />
                                    Ajouter aux favoris
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            @endif

            @if ($memoire->couverture_url)
                {{-- Page de garde : image du PDF, jamais le PDF lui-même --}}
                <figure class="overflow-hidden rounded-xl border border-slate-300 bg-white">
                    <img
                        src="{{ $memoire->couverture_url }}"
                        alt="Page de garde du mémoire : {{ $memoire->titre }}"
                        width="320"
                        height="427"
                        decoding="async"
                        class="h-auto w-full object-cover object-top"
                    >
                    <figcaption class="border-t border-slate-300 px-4 py-2 text-xs text-slate-600">Page de garde du mémoire</figcaption>
                </figure>
            @endif

            <dl class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 text-sm">
                @if ($memoire->filiere)
                    <div>
                        <dt class="font-medium text-slate-600">Filière</dt>
                        <dd class="mt-0.5 text-base text-slate-900">{{ $memoire->filiere->nom }}</dd>
                    </div>
                @endif
                @if ($memoire->anneeAcademique)
                    <div>
                        <dt class="font-medium text-slate-600">Année académique</dt>
                        <dd class="mt-0.5 text-base text-slate-900">{{ $memoire->anneeAcademique->libelle }}</dd>
                    </div>
                @endif
                @if ($memoire->encadreur)
                    <div>
                        <dt class="font-medium text-slate-600">Encadreur</dt>
                        <dd class="mt-0.5 text-base text-slate-900">{{ $memoire->encadreur }}</dd>
                    </div>
                @endif
                @if ($motsCles->isNotEmpty())
                    <div>
                        <dt class="font-medium text-slate-600">Mots-clés</dt>
                        <dd class="mt-1.5">
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($motsCles as $mot)
                                    <li class="rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-slate-800">{{ $mot }}</li>
                                @endforeach
                            </ul>
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="font-medium text-slate-600">Lectures</dt>
                    <dd class="mt-0.5 text-base text-slate-900">{{ $nbLectures }}</dd>
                </div>
            </dl>
        </aside>

        <div class="min-w-0 space-y-8">
            {{-- Code d'accès : affiché une seule fois, juste après le paiement --}}
            @if (session('jeton_acces'))
                <section aria-labelledby="titre-jeton" class="rounded-xl border border-green-600 bg-green-50 p-5 text-green-900">
                    <h2 id="titre-jeton" class="flex items-center gap-2 font-heading text-xl font-semibold">
                        <x-icone name="circle-check" class="size-5" />
                        Votre code d’accès
                    </h2>
                    <p class="mt-2 max-w-prose">
                        Notez-le maintenant : il ne sera plus affiché. Il ouvre la lecture de ce mémoire sur n’importe quel appareil, sans limite de durée.
                    </p>
                    <label for="code-genere" class="sr-only">Code d’accès</label>
                    <input id="code-genere" type="text" readonly value="{{ session('jeton_acces') }}" onfocus="this.select()" class="mt-3 h-12 w-full max-w-md rounded-lg border border-green-700 bg-white px-3 font-mono text-lg tracking-wider text-slate-900">
                </section>
            @endif

            @if ($acces)
                {{-- Lecture intégrée : connecté, ou détenteur d'un code payé --}}
                <section aria-labelledby="titre-lecture">
                    <h2 id="titre-lecture" class="sr-only">Lecture en ligne</h2>
                    <x-pdf-reader
                        :title="'Lecture du mémoire : '.$memoire->titre"
                        :pdf-url="route('public.memoires.lecture', $memoire)"
                        :progress-url="route('public.memoires.progression.store', $memoire)"
                        :progression="$progression"
                        :secure-reading="true"
                    />
                </section>
            @else
                {{-- Visiteur sans accès : paiement FedaPay --}}
                <section aria-labelledby="titre-acces" class="rounded-xl border border-slate-300 bg-white p-5 sm:p-6">
                    <h2 id="titre-acces" class="font-heading text-2xl font-semibold">Lire ce mémoire</h2>
                    <p class="mt-2 max-w-prose text-slate-700">
                        L’accès en lecture en ligne coûte {{ $prixAffiche }}, à payer une seule fois.
                        Vous recevez ensuite un code d’accès personnel, valable sans limite de durée.
                    </p>

                    @error('transaction_id')
                        <div id="erreur-transaction" role="alert" class="mt-4 flex gap-3 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-900">
                            <x-icone name="circle-x" class="mt-0.5 size-5" />
                            <p>{{ $message }}</p>
                        </div>
                    @enderror

                    <p id="erreur-widget" role="alert" hidden class="mt-4 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-900">
                        Le module de paiement n’a pas pu se charger. Vérifiez votre connexion puis rechargez la page.
                    </p>

                    <div id="alerte-lenteur" role="alert" hidden class="mt-4 space-y-2 rounded-lg border border-amber-500 bg-amber-50 p-4 text-sm text-amber-900">
                        <p>
                            La fenêtre de paiement ne s’est pas ouverte (le service FedaPay met trop de temps à répondre).
                            Utilisez la page de paiement directe ci-dessous : elle passe par un autre serveur de FedaPay.
                        </p>
                        <p>
                            <a href="{{ route('public.paiement.lien', $memoire) }}" class="font-semibold underline underline-offset-2">
                                Continuer sur la page de paiement FedaPay
                            </a>
                        </p>
                    </div>

                    @if ($paiementEnCours)
                        <div class="mt-4 space-y-2 rounded-lg border border-slate-400 bg-slate-50 p-4 text-sm text-slate-800">
                            <p class="font-medium">
                                Paiement en cours (référence #{{ $paiementEnCours['transaction_id'] }}).
                            </p>
                            <p>
                                Si vous venez de payer sur la page FedaPay, cliquez ci-dessous : l’accès est vérifié et ouvert
                                automatiquement, sans ressaisir de numéro de reçu.
                            </p>
                            <form method="POST" action="{{ route('public.paiement.verifier', $memoire) }}">
                                @csrf
                                <button type="submit" data-loading="Vérification…" class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-[color:var(--color-primary)] px-4 text-sm font-medium text-white transition-colors duration-200 hover:bg-[color:var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60">
                                    <x-icone name="circle-check" class="size-4" />
                                    J’ai payé — vérifier mon paiement
                                </button>
                            </form>
                        </div>
                    @endif

                    @unless ($fedapay['configure'])
                        <p class="mt-4 rounded-lg border border-amber-500 bg-amber-50 p-4 text-sm text-amber-900">
                            Le paiement en ligne n’est pas encore configuré (clés FedaPay absentes).
                            Contactez la bibliothèque pour obtenir un code d’accès.
                        </p>
                    @endunless

                    @if ($fedapay['configure'])
                        @unless ($fedapay['widget'])
                            <p class="mt-4 rounded-lg border border-slate-300 bg-slate-50 p-4 text-sm text-slate-700">
                                La fenêtre de paiement intégrée est momentanément indisponible chez FedaPay.
                                Le bouton ci-dessous ouvre la page de paiement sécurisée de FedaPay, qui fonctionne normalement.
                            </p>
                        @endunless
                    @endif

                    @if ($fedapay['configure'] || $fedapay['demo'])
                        {{-- Actions de paiement : pleine largeur sur mobile, côte à côte dès sm --}}
                        <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                            @if ($fedapay['configure'] && $fedapay['widget'])
                                <button
                                    id="btn-payer"
                                    type="button"
                                    class="inline-flex h-12 w-full shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-[color:var(--color-primary)] px-5 text-base font-medium text-white transition-colors duration-200 hover:bg-[color:var(--color-primary-hover)] sm:w-auto"
                                >
                                    <x-icone name="credit-card" class="size-5" />
                                    Payer {{ $prixAffiche }}
                                </button>
                            @endif

                            @if ($fedapay['configure'])
                                <a
                                    href="{{ route('public.paiement.lien', $memoire) }}"
                                    @class([
                                        'inline-flex h-12 w-full shrink-0 items-center justify-center gap-2 rounded-lg px-5 text-base font-medium transition-colors duration-200 sm:w-auto',
                                        'bg-[color:var(--color-primary)] text-white hover:bg-[color:var(--color-primary-hover)]' => ! $fedapay['widget'],
                                        'border border-slate-500 bg-white text-slate-800 hover:bg-slate-50' => $fedapay['widget'],
                                    ])
                                >
                                    <x-icone :name="$fedapay['widget'] ? 'external-link' : 'credit-card'" class="size-5" />
                                    {{ $fedapay['widget'] ? 'Payer sur la page FedaPay' : 'Payer '.$prixAffiche.' sur la page FedaPay' }}
                                </a>
                            @endif

                            @if ($fedapay['demo'])
                                <form method="POST" action="{{ route('public.paiement.demo', $memoire) }}" data-loading="Simulation…" class="w-full shrink-0 sm:w-auto">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="Réservé aux tests locaux : délivre un code d’accès sans paiement réel."
                                        class="inline-flex h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-amber-600 bg-amber-50 px-5 text-base font-medium text-amber-900 transition-colors duration-200 hover:bg-amber-100 sm:w-auto"
                                    >
                                        <x-icone name="lock" class="size-5" />
                                        Paiement de test (sans frais)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @guest
                        <p class="mt-4 text-sm text-slate-600">
                            Étudiant de l’ENEAM ?
                            <a href="{{ route('login') }}" class="font-medium text-[color:var(--color-primary)] underline underline-offset-2">Connectez-vous</a>
                            pour lire gratuitement.
                        </p>
                    @endguest

                    {{-- Envoi de la référence de transaction : la confirmation réelle se fait côté serveur --}}
                    <form id="formulaire-paiement" method="POST" action="{{ route('public.paiement.store', $memoire) }}" class="hidden">
                        @csrf
                        <input type="hidden" id="transaction_id_widget" name="transaction_id">
                    </form>

                    <details class="mt-6 border-t border-slate-300 pt-4" {{ $errors->has('code') || $errors->has('transaction_id') ? 'open' : '' }}>
                        <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-[color:var(--color-primary)] underline underline-offset-2">
                            J’ai déjà payé
                        </summary>

                        <div class="mt-4 grid gap-6 md:grid-cols-2">
                            <form method="POST" action="{{ route('public.acces.store', $memoire) }}" class="space-y-2">
                                @csrf
                                <label for="code" class="block text-sm font-medium text-slate-800">J’ai un code d’accès</label>
                                <input
                                    id="code"
                                    name="code"
                                    type="text"
                                    autocomplete="off"
                                    autocapitalize="characters"
                                    spellcheck="false"
                                    required
                                    @error('code') aria-invalid="true" aria-describedby="code-erreur" @enderror
                                    class="{{ $champ }} font-mono tracking-wider"
                                >
                                @error('code')
                                    <p id="code-erreur" class="text-sm text-red-700">{{ $message }}</p>
                                @enderror
                                <button type="submit" data-loading="Vérification…" class="inline-flex h-12 cursor-pointer items-center justify-center rounded-lg border border-slate-500 bg-white px-5 text-base font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60">
                                    Ouvrir avec mon code
                                </button>
                            </form>

                            <form method="POST" action="{{ route('public.paiement.store', $memoire) }}" class="space-y-2">
                                @csrf
                                <label for="transaction_id_manuel" class="block text-sm font-medium text-slate-800">J’ai payé mais je n’ai pas de code</label>
                                <input
                                    id="transaction_id_manuel"
                                    name="transaction_id"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]+"
                                    autocomplete="off"
                                    spellcheck="false"
                                    value="{{ old('transaction_id') }}"
                                    required
                                    aria-describedby="aide-numero-recu{{ $errors->has('transaction_id') ? ' erreur-transaction' : '' }}"
                                    @error('transaction_id') aria-invalid="true" @enderror
                                    class="{{ $champ }} font-mono"
                                >
                                <p id="aide-numero-recu" class="text-sm text-slate-600">
                                    <span class="font-medium">Numéro du reçu FedaPay, chiffres uniquement.</span>
                                    Pour un reçu comme FEDAR-12345, saisissez 12345.
                                </p>
                                <button type="submit" data-loading="Vérification…" class="inline-flex h-12 cursor-pointer items-center justify-center rounded-lg border border-slate-500 bg-white px-5 text-base font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60">
                                    Vérifier mon paiement
                                </button>
                            </form>
                        </div>
                    </details>
                </section>
            @endif

            <section aria-labelledby="titre-resume" class="rounded-xl border border-slate-300 bg-white p-5 sm:p-6">
                <h2 id="titre-resume" class="font-heading text-2xl font-semibold">Résumé</h2>
                <p class="mt-3 max-w-prose whitespace-pre-line leading-relaxed text-slate-800">{{ $memoire->resume }}</p>
            </section>
        </div>
    </div>
@endsection

@if (! $acces && $fedapay['configure'] && $fedapay['widget'])
    @push('scripts')
        <script src="https://cdn.fedapay.com/checkout.js?v=1.1.7"></script>
        <script>
            (function () {
                var bouton = document.getElementById('btn-payer');
                var erreur = document.getElementById('erreur-widget');
                var alerteLenteur = document.getElementById('alerte-lenteur');
                if (!bouton) { return; }

                // FedaPay peut mettre très longtemps (voire ne jamais répondre) : au-delà de 20 s,
                // on le dit clairement au lieu de laisser une fenêtre vide sans explication.
                function surveillerWidget() {
                    var debut = Date.now();
                    var iframe = null;
                    var chargee = false;

                    var minuteur = setInterval(function () {
                        if (!iframe) {
                            iframe = document.querySelector('iframe[id^="fedapay_iframe_"]');

                            if (iframe) {
                                iframe.addEventListener('load', function () {
                                    chargee = true;

                                    if (alerteLenteur) { alerteLenteur.hidden = true; }
                                });
                            }
                        }

                        if (chargee) {
                            clearInterval(minuteur);
                            return;
                        }

                        if (Date.now() - debut > 20000) {
                            clearInterval(minuteur);

                            if (alerteLenteur) { alerteLenteur.hidden = false; }
                        }
                    }, 500);
                }

                bouton.addEventListener('click', async function () {
                    if (typeof FedaPay === 'undefined' || typeof FedaPay.init !== 'function') {
                        erreur.hidden = false;
                        return;
                    }

                    bouton.disabled = true;
                    erreur.hidden = true;

                    try {
                        var reponse = await fetch(@json(route('public.paiement.transaction', $memoire)), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('#formulaire-paiement input[name="_token"]').value
                            }
                        });
                        var donnees = await reponse.json();

                        if (!reponse.ok || !donnees.transaction_id) {
                            throw new Error(donnees.message || 'Le paiement ne peut pas être préparé pour le moment.');
                        }

                        // Checkout.js appelle onComplete avec UN SEUL objet : { reason, transaction }
                        // (voir cdn.fedapay.com/checkout.js). Toute autre signature casse le retour de paiement.
                        var widget = FedaPay.init({
                            public_key: @json($fedapay['cle']),
                            environment: @json($fedapay['sandbox'] ? 'sandbox' : 'live'),
                            locale: 'fr',
                            transaction: {
                                id: donnees.transaction_id,
                                amount: donnees.montant,
                                description: donnees.description
                            },
                            onComplete: function (resultat) {
                                var transaction = resultat && resultat.transaction;
                                var id = transaction && transaction.id != null ? String(transaction.id) : '';

                                // La confirmation réelle (statut, montant, mémoire, devise) est
                                // refaite côté serveur : ici on transmet seulement la référence.
                                if (!/^\d+$/.test(id)) { return; }

                                document.getElementById('transaction_id_widget').value = id;
                                document.getElementById('formulaire-paiement').submit();
                            }
                        });
                        widget.open();
                        surveillerWidget();
                    } catch (e) {
                        erreur.textContent = e.message || 'Le paiement ne peut pas être préparé pour le moment.';
                        erreur.hidden = false;
                    } finally {
                        bouton.disabled = false;
                    }
                });
            })();
        </script>
    @endpush
@endif

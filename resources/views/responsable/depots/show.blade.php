@extends('layouts.admin')

@section('title', $memoire->titre)
@section('heading', $memoire->titre)

@section('content')
    @php
        $motsCles = collect(preg_split('/[,;]+/', (string) $memoire->mots_cles))
            ->map(fn ($mot) => trim($mot))
            ->filter()
            ->values();
        $enEmbargo = $memoire->statut === 'valide'
            && $memoire->date_embargo
            && $memoire->date_embargo->isFuture();
        $auteur = trim(($memoire->auteur_prenom ?? '').' '.($memoire->auteur_nom ?? ''));
    @endphp

    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-journal-check"></i> SUIVI DU DÉPÔT</p>
                <p class="admin-banner-description">Consultez le statut et les informations de votre mémoire.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('responsable.depots.index') }}">
                <i class="bi bi-arrow-left"></i> Mes dépôts
            </a>
        </section>

        @if ($memoire->statut === 'rejete' && $memoire->motif_rejet)
            <div class="alert alert-danger" role="alert">
                <strong>Motif du rejet</strong>
                <p class="mb-0 mt-1 whitespace-pre-line">{{ $memoire->motif_rejet }}</p>
            </div>
        @endif

        <section class="admin-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">STATUT DU DOSSIER</p>
                    <h2>
                        @switch($memoire->statut)
                            @case('soumis') Soumis @break
                            @case('en_verification') En vérification @break
                            @case('valide') Validé @break
                            @case('rejete') Rejeté @break
                            @default Statut inconnu
                        @endswitch
                    </h2>
                    <p>Déposé le {{ $memoire->created_at->format('d/m/Y à H:i') }}</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></span>
            </header>
            <div class="admin-panel-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Auteur</dt>
                    <dd class="col-sm-9">{{ $auteur !== '' ? $auteur : Auth::user()->name }}</dd>
                    @if ($memoire->autres_auteurs)
                        <dt class="col-sm-3">Autres auteurs</dt>
                        <dd class="col-sm-9">{{ $memoire->autres_auteurs }}</dd>
                    @endif
                    <dt class="col-sm-3">Filière</dt>
                    <dd class="col-sm-9">{{ $memoire->filiere->nom }}</dd>
                    <dt class="col-sm-3">Année académique</dt>
                    <dd class="col-sm-9">{{ $memoire->anneeAcademique->libelle }}</dd>
                    <dt class="col-sm-3">Détection de plagiat</dt>
                    <dd class="col-sm-9">
                        <x-similarite-badge-admin :memoire="$memoire" />
                        @if ($memoire->memoireSimilaire)
                            <span class="ms-2 small text-muted">
                                mémoire le plus proche :
                                @if ($memoire->memoireSimilaire->statut === 'valide')
                                    <a href="{{ route('public.catalogue.show', $memoire->memoireSimilaire) }}" class="admin-table-link">{{ $memoire->memoireSimilaire->titre }}</a>
                                @else
                                    un dépôt antérieur non publié
                                @endif
                            </span>
                        @endif
                    </dd>
                    @if ($memoire->encadreur)
                        <dt class="col-sm-3">Encadreur</dt>
                        <dd class="col-sm-9">{{ $memoire->encadreur }}</dd>
                    @endif
                    @if ($motsCles->isNotEmpty())
                        <dt class="col-sm-3">Mots-clés</dt>
                        <dd class="col-sm-9">
                            <ul class="mb-0 flex flex-wrap gap-2">
                                @foreach ($motsCles as $mot)
                                    <li class="rounded-md border border-slate-300 bg-slate-50 px-2 py-1">{{ $mot }}</li>
                                @endforeach
                            </ul>
                        </dd>
                    @endif
                    <dt class="col-sm-3">Téléchargement</dt>
                    <dd class="col-sm-9">Réservé aux étudiants connectés de l’ENEAM</dd>
                    @if ($enEmbargo)
                        <dt class="col-sm-3">Publication prévue</dt>
                        <dd class="col-sm-9">{{ $memoire->date_embargo->format('d/m/Y') }}</dd>
                    @elseif ($memoire->statut === 'valide')
                        <dt class="col-sm-3">Publication</dt>
                        <dd class="col-sm-9">
                            Disponible dans le catalogue
                            <a class="admin-table-link ms-2" href="{{ route('public.catalogue.show', $memoire) }}">
                                Voir le mémoire <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        </dd>
                    @endif
                </dl>

                <hr>
                <h3>Résumé</h3>
                <p class="mb-0 whitespace-pre-line">{{ $memoire->resume }}</p>

                @if (in_array($memoire->statut, ['soumis', 'en_verification'], true))
                    <div class="mt-4">
                        <a class="admin-primary-link" href="{{ route('responsable.validations.show', $memoire) }}">
                            Examiner ce mémoire <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <section class="admin-panel mt-4">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">DOCUMENT DÉPOSÉ</p>
                    <h2>Lecture du PDF</h2>
                    <p>Consultez le document transmis avec ce dépôt.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-file-earmark-pdf"></i></span>
            </header>
            <div class="admin-panel-body">
                <x-pdf-reader
                    :title="'Lecture du mémoire : '.$memoire->titre"
                    :pdf-url="route('public.memoires.lecture', $memoire)"
                />
            </div>
        </section>
    </div>
@endsection

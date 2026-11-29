@extends('layouts.admin')

@section('title', $memoire->titre)
@section('heading', $memoire->titre)

@section('content')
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
                <p class="mb-0 mt-1">{{ $memoire->motif_rejet }}</p>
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
                            @default Rejeté
                        @endswitch
                    </h2>
                    <p>Déposé le {{ $memoire->created_at->format('d/m/Y à H:i') }}</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></span>
            </header>
            <div class="admin-panel-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Filière</dt>
                    <dd class="col-sm-9">{{ $memoire->filiere->nom }}</dd>
                    <dt class="col-sm-3">Année académique</dt>
                    <dd class="col-sm-9">{{ $memoire->anneeAcademique->libelle }}</dd>
                    @if ($memoire->encadreur)
                        <dt class="col-sm-3">Encadreur</dt>
                        <dd class="col-sm-9">{{ $memoire->encadreur }}</dd>
                    @endif
                    @if ($memoire->date_embargo && $memoire->date_embargo->isFuture())
                        <dt class="col-sm-3">Publication prévue</dt>
                        <dd class="col-sm-9">{{ $memoire->date_embargo->format('d/m/Y') }}</dd>
                    @endif
                </dl>

                <hr>
                <h3>Résumé</h3>
                <p class="mb-0">{{ $memoire->resume }}</p>

                @if (in_array($memoire->statut, ['soumis', 'en_verification'], true))
                    <div class="mt-4">
                        <a class="admin-primary-link" href="{{ route('responsable.validations.show', $memoire) }}">
                            Examiner ce mémoire <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

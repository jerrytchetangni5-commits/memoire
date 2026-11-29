@extends('layouts.admin')

@section('title', 'Administration')
@section('heading', 'Administration de la plateforme')

@section('content')
    <div class="admin-screen admin-dashboard">
        <section class="admin-page-banner admin-dashboard-banner">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-sliders"></i> ADMINISTRATION SYSTÈME</p>
                <h2>Les outils de gestion de la bibliothèque.</h2>
                <p>Gérez les comptes et les référentiels. Le suivi et la validation des mémoires sont réservés au responsable de la bibliothèque.</p>
            </div>
            <div class="admin-page-banner-art" aria-hidden="true">
                <span class="admin-banner-orbit"></span>
                <span class="admin-banner-icon"><i class="bi bi-gear"></i></span>
                <span class="admin-banner-art-label"><i class="bi bi-shield-check"></i> Administration</span>
            </div>
        </section>

        <div class="row g-3">
            <div class="col-md-6">
                <section class="admin-panel h-100">
                    <header class="admin-panel-heading">
                        <div>
                            <p class="admin-panel-kicker">ACCÈS À LA PLATEFORME</p>
                            <h2>Comptes et rôles</h2>
                            <p>{{ number_format($comptesActifs, 0, ',', ' ') }} compte{{ $comptesActifs === 1 ? '' : 's' }} actif{{ $comptesActifs === 1 ? '' : 's' }}. Créez des comptes et gérez leur activation et leur rôle.</p>
                        </div>
                        <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                    </header>
                    <div class="admin-panel-body">
                        <a class="admin-primary-link" href="{{ route('admin.utilisateurs.index') }}">
                            Gérer les comptes <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </section>
            </div>
            <div class="col-md-6">
                <section class="admin-panel h-100">
                    <header class="admin-panel-heading">
                        <div>
                            <p class="admin-panel-kicker">INSCRIPTIONS</p>
                            <h2>Annuaire ENEAM</h2>
                            <p>Maintenez la liste de référence utilisée pour les inscriptions étudiantes.</p>
                        </div>
                        <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
                    </header>
                    <div class="admin-panel-body">
                        <a class="admin-secondary-link" href="{{ route('admin.annuaire.index') }}">
                            Gérer l’annuaire <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </section>
            </div>
            <div class="col-md-6">
                <section class="admin-panel h-100">
                    <header class="admin-panel-heading">
                        <div>
                            <p class="admin-panel-kicker">RÉFÉRENTIELS</p>
                            <h2>Filières et années</h2>
                            <p>Maintenez à jour le classement des mémoires.</p>
                        </div>
                        <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></span>
                    </header>
                    <div class="admin-panel-body d-flex flex-wrap gap-2">
                        <a class="admin-secondary-link" href="{{ route('admin.filieres.index') }}">Gérer les filières</a>
                        <a class="admin-secondary-link" href="{{ route('admin.annees-academiques.index') }}">Gérer les années</a>
                    </div>
                </section>
            </div>
            <div class="col-md-6">
                <section class="admin-panel h-100">
                    <header class="admin-panel-heading">
                        <div>
                            <p class="admin-panel-kicker">PUBLICATION</p>
                            <h2>Délai d’embargo</h2>
                            <p>Définissez après combien de temps les mémoires validés deviennent visibles.</p>
                        </div>
                        <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                    </header>
                    <div class="admin-panel-body">
                        <a class="admin-secondary-link" href="{{ route('admin.embargo.edit') }}">
                            Configurer l’embargo <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

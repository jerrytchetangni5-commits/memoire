@extends('layouts.admin')

@section('title', 'Créer un compte utilisateur')
@section('heading', 'Créer un compte utilisateur')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-person-plus"></i> COMMUNAUTÉ ENEAM</p>
                <p class="admin-banner-description">Créez un accès adapté au rôle de chaque membre de la bibliothèque.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('admin.utilisateurs.index') }}">
                <i class="bi bi-arrow-left"></i> Retour aux utilisateurs
            </a>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">NOUVEAU COMPTE</p>
                    <h2>Profil et accès</h2>
                    <p>Les champs requis s’adaptent au rôle sélectionné.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
            </header>
            <div class="admin-form-body">
                <aside class="admin-user-create-note" role="note">
                    <i class="bi bi-info-circle"></i>
                    <p>Les étudiants se connectent avec leur matricule et un code temporaire reçu par e-mail. Les responsables et administrateurs utilisent un mot de passe.</p>
                </aside>

                @include('admin.utilisateurs._form', [
                    'user' => null,
                    'filieres' => $filieres,
                    'action' => route('admin.utilisateurs.store'),
                    'method' => 'POST',
                    'submitLabel' => 'Créer le compte',
                ])
            </div>
        </section>
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Modifier un compte')
@section('heading', 'Modifier un compte utilisateur')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-person-gear"></i> GESTION DES ACCÈS</p>
                <p class="admin-banner-description">Mettez à jour le profil, le rôle et les informations de connexion.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('admin.utilisateurs.index') }}">
                <i class="bi bi-arrow-left"></i> Retour aux utilisateurs
            </a>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">COMPTE UTILISATEUR</p>
                    <h2>{{ $user->name }}</h2>
                    <p>Le statut d’activation se gère depuis la liste des comptes.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
            </header>
            <div class="admin-form-body">
                <aside class="admin-user-create-note" role="note">
                    <i class="bi bi-info-circle"></i>
                    <p>Un mot de passe laissé vide est conservé. Un mot de passe est exigé si un compte sans mot de passe reçoit le rôle de responsable ou d’administrateur.</p>
                </aside>

                @include('admin.utilisateurs._form', [
                    'user' => $user,
                    'filieres' => $filieres,
                    'action' => route('admin.utilisateurs.update', $user),
                    'method' => 'PUT',
                    'submitLabel' => 'Enregistrer les modifications',
                ])
            </div>
        </section>
    </div>
@endsection

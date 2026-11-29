@extends('layouts.admin')

@section('title', 'Modifier une entrée de l’annuaire')
@section('heading', 'Modifier une entrée de l’annuaire')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-person-gear"></i> INSCRIPTIONS ÉTUDIANTES</p>
                <p class="admin-banner-description">Mettez à jour les informations de référence utilisées lors de l’inscription.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('admin.annuaire.index') }}">
                <i class="bi bi-arrow-left"></i> Retour à l’annuaire
            </a>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">ENTRÉE DE L’ANNUAIRE</p>
                    <h2>{{ $etudiant->prenom }} {{ $etudiant->nom }}</h2>
                    <p>Matricule {{ $etudiant->matricule }}</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-pencil-square"></i></span>
            </header>
            <div class="admin-form-body">
                @if ($compteCree)
                    <aside class="admin-user-create-note" role="note">
                        <i class="bi bi-info-circle"></i>
                        <p>Un compte étudiant existe déjà. Ces modifications mettent à jour l’annuaire, pas le profil du compte existant.</p>
                    </aside>
                @endif

                @include('admin.annuaire._form', [
                    'etudiant' => $etudiant,
                    'filieres' => $filieres,
                    'action' => route('admin.annuaire.update', $etudiant),
                    'method' => 'PUT',
                    'submitLabel' => 'Enregistrer',
                    'matriculeVerrouille' => $compteCree,
                ])
            </div>
        </section>
    </div>
@endsection

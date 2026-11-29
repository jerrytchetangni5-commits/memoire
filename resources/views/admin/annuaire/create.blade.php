@extends('layouts.admin')

@section('title', 'Ajouter à l’annuaire')
@section('heading', 'Ajouter un étudiant à l’annuaire')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-person-plus"></i> INSCRIPTIONS ÉTUDIANTES</p>
                <p class="admin-banner-description">Vérifiez les coordonnées : elles devront correspondre lors de l’inscription.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('admin.annuaire.index') }}">
                <i class="bi bi-arrow-left"></i> Retour à l’annuaire
            </a>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">NOUVELLE ENTRÉE</p>
                    <h2>Coordonnées de l’étudiant</h2>
                    <p>Le matricule et l’adresse e-mail doivent être uniques.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
            </header>
            <div class="admin-form-body">
                @include('admin.annuaire._form', [
                    'etudiant' => null,
                    'filieres' => $filieres,
                    'action' => route('admin.annuaire.store'),
                    'method' => 'POST',
                    'submitLabel' => 'Ajouter à l’annuaire',
                    'matriculeVerrouille' => false,
                ])
            </div>
        </section>
    </div>
@endsection

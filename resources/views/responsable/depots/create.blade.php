@extends('layouts.admin')

@section('title', 'Déposer un mémoire')
@section('heading', 'Déposer un mémoire')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-cloud-upload"></i> DÉPÔT DE MÉMOIRE</p>
                <p class="admin-banner-description">Votre dépôt suit le même circuit de vérification qu’un dépôt étudiant.</p>
            </div>
            <a class="admin-secondary-link" href="{{ route('responsable.depots.index') }}">
                <i class="bi bi-arrow-left"></i> Mes dépôts
            </a>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">NOUVEAU DOSSIER</p>
                    <h2>Informations du mémoire</h2>
                    <p>Les champs marqués comme facultatifs peuvent rester vides.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-journal-plus"></i></span>
            </header>
            <div class="admin-form-body">
                <form class="admin-form" method="POST" action="{{ route('responsable.depots.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="titre">Titre du mémoire</label>
                        <input class="form-control admin-form-control @error('titre') is-invalid @enderror" id="titre" name="titre" type="text" maxlength="255" value="{{ old('titre') }}" required>
                        @error('titre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="resume">Résumé</label>
                        <textarea class="form-control admin-form-control @error('resume') is-invalid @enderror" id="resume" name="resume" rows="7" required>{{ old('resume') }}</textarea>
                        @error('resume') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="mots_cles">Mots-clés (facultatif)</label>
                        <input class="form-control admin-form-control @error('mots_cles') is-invalid @enderror" id="mots_cles" name="mots_cles" type="text" maxlength="255" value="{{ old('mots_cles') }}">
                        @error('mots_cles') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="encadreur">Encadreur (facultatif)</label>
                        <input class="form-control admin-form-control @error('encadreur') is-invalid @enderror" id="encadreur" name="encadreur" type="text" maxlength="150" value="{{ old('encadreur') }}">
                        @error('encadreur') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="autres_auteurs">Autres auteurs (facultatif)</label>
                        <input class="form-control admin-form-control @error('autres_auteurs') is-invalid @enderror" id="autres_auteurs" name="autres_auteurs" type="text" maxlength="255" value="{{ old('autres_auteurs') }}">
                        @error('autres_auteurs') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="filiere_id">Filière</label>
                        <select class="form-select admin-form-control @error('filiere_id') is-invalid @enderror" id="filiere_id" name="filiere_id" required>
                            <option value="">Choisir une filière</option>
                            @foreach ($filieres as $filiere)
                                <option value="{{ $filiere->id }}" @selected((string) old('filiere_id') === (string) $filiere->id)>{{ $filiere->nom }}</option>
                            @endforeach
                        </select>
                        @error('filiere_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="annee_academique_id">Année académique</label>
                        <select class="form-select admin-form-control @error('annee_academique_id') is-invalid @enderror" id="annee_academique_id" name="annee_academique_id" required>
                            <option value="">Choisir une année académique</option>
                            @foreach ($annees as $annee)
                                <option value="{{ $annee->id }}" @selected((string) old('annee_academique_id') === (string) $annee->id)>{{ $annee->libelle }}</option>
                            @endforeach
                        </select>
                        @error('annee_academique_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="fichier">Fichier PDF</label>
                        <input class="form-control admin-form-control @error('fichier') is-invalid @enderror" id="fichier" name="fichier" type="file" accept="application/pdf,.pdf" required>
                        <p class="admin-form-help">PDF uniquement, 20 Mo maximum.</p>
                        @error('fichier') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="admin-form-field">
                        <label class="admin-form-label">
                            <input name="telechargement_autorise" type="checkbox" value="1" @checked(old('telechargement_autorise'))>
                            Autoriser le téléchargement du PDF
                        </label>
                    </div>

                    <p class="admin-form-help">Le mémoire sera comparé aux dépôts existants et, s’il n’est pas rejeté automatiquement pour similarité excessive, ajouté à la file de validation.</p>

                    <div class="admin-form-actions">
                        <button class="admin-primary-link" type="submit">Déposer le mémoire <i class="bi bi-arrow-right"></i></button>
                        <a class="admin-secondary-link" href="{{ route('responsable.depots.index') }}">Annuler</a>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection

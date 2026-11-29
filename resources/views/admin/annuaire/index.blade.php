@extends('layouts.admin')

@section('title', 'Annuaire ENEAM')
@section('heading', 'Annuaire des étudiants ENEAM')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-person-vcard"></i> INSCRIPTIONS ÉTUDIANTES</p>
                <p class="admin-banner-description">Les étudiants doivent fournir le matricule et l’adresse e-mail enregistrés ici pour créer leur compte.</p>
            </div>
            <a class="admin-primary-link" href="{{ route('admin.annuaire.create') }}">
                <i class="bi bi-person-plus"></i> Ajouter un étudiant
            </a>
        </section>

        <section class="admin-filter-panel">
            <form class="admin-user-filters" method="GET" action="{{ route('admin.annuaire.index') }}">
                <div class="admin-filter-search">
                    <label class="visually-hidden" for="annuaire-search">Rechercher dans l’annuaire</label>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input
                        class="form-control"
                        id="annuaire-search"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nom, e-mail ou matricule"
                    >
                </div>
                <button class="admin-secondary-link" type="submit">
                    <i class="bi bi-search"></i> Rechercher
                </button>
                @if ($search !== '')
                    <a class="admin-secondary-link" href="{{ route('admin.annuaire.index') }}">Effacer</a>
                @endif
            </form>
        </section>

        <section class="admin-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">LISTE DE RÉFÉRENCE</p>
                    <h2>Étudiants autorisés à s’inscrire</h2>
                    <p>{{ $etudiants->total() }} entrée{{ $etudiants->total() === 1 ? '' : 's' }} trouvée{{ $etudiants->total() === 1 ? '' : 's' }}.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
            </header>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Étudiant</th>
                            <th scope="col">Matricule</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Filière</th>
                            <th scope="col">Inscription</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($etudiants as $etudiant)
                            @php($compteCree = in_array($etudiant->matricule, $matriculesInscrits, true))
                            <tr>
                                <td class="admin-table-primary">{{ $etudiant->prenom }} {{ $etudiant->nom }}</td>
                                <td><span class="admin-code-chip">{{ $etudiant->matricule }}</span></td>
                                <td class="admin-user-email">{{ $etudiant->email }}</td>
                                <td>{{ $etudiant->filiere?->nom ?? 'Non renseignée' }}</td>
                                <td>
                                    <span class="admin-status-badge {{ $compteCree ? 'admin-status-green' : 'admin-status-muted' }}">
                                        <span></span>{{ $compteCree ? 'Compte créé' : 'Inscription ouverte' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="admin-row-actions">
                                        <a
                                            class="admin-icon-action"
                                            href="{{ route('admin.annuaire.edit', $etudiant) }}"
                                            aria-label="Modifier l’entrée de {{ $etudiant->prenom }} {{ $etudiant->nom }}"
                                            title="Modifier"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        @unless ($compteCree)
                                            <form
                                                method="POST"
                                                action="{{ route('admin.annuaire.destroy', $etudiant) }}"
                                                onsubmit="return confirm('Retirer cet étudiant de l’annuaire ?')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    class="admin-icon-action admin-icon-action-danger"
                                                    type="submit"
                                                    aria-label="Retirer {{ $etudiant->prenom }} {{ $etudiant->nom }} de l’annuaire"
                                                    title="Retirer"
                                                >
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="admin-empty-state">
                                        <span class="admin-empty-icon"><i class="bi bi-person-vcard"></i></span>
                                        <h3>Aucun étudiant trouvé</h3>
                                        <p>Ajoutez les étudiants à l’annuaire pour leur permettre de s’inscrire.</p>
                                        <a class="admin-secondary-link" href="{{ route('admin.annuaire.create') }}">
                                            Ajouter un étudiant <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($etudiants->hasPages())
                <div class="admin-panel-footer">
                    {{ $etudiants->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection

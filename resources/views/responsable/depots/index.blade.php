@extends('layouts.admin')

@section('title', 'Mes dépôts')
@section('heading', 'Mes dépôts')
@section('subtitle', 'Consultez l’avancement des mémoires que vous avez déposés.')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-cloud-upload"></i> DÉPÔTS PERSONNELS</p>
                <p class="admin-banner-description">Déposez un mémoire et suivez son traitement dans le circuit de validation.</p>
            </div>
            <a class="admin-primary-link" href="{{ route('responsable.depots.create') }}">
                <i class="bi bi-plus-lg"></i> Déposer un mémoire
            </a>
        </section>

        <section class="admin-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">SUIVI PERSONNEL</p>
                    <h2>Historique de mes dépôts</h2>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-journals"></i></span>
            </header>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Mémoire</th>
                            <th scope="col">Filière</th>
                            <th scope="col">Année académique</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Similarité</th>
                            <th scope="col">Déposé le</th>
                            <th scope="col" class="text-end">Dossier</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($memoires as $memoire)
                            <tr>
                                <td class="admin-table-primary">{{ $memoire->titre }}</td>
                                <td>{{ $memoire->filiere->nom }}</td>
                                <td>{{ $memoire->anneeAcademique->libelle }}</td>
                                <td>
                                    <span class="admin-status-badge admin-status-{{ match($memoire->statut) {
                                        'soumis' => 'blue',
                                        'en_verification' => 'orange',
                                        'valide' => 'green',
                                        default => 'red',
                                    } }}">
                                        <span></span>
                                        {{ match ($memoire->statut) {
                                            'soumis' => 'Soumis',
                                            'en_verification' => 'En vérification',
                                            'valide' => 'Validé',
                                            'rejete' => 'Rejeté',
                                            default => 'Statut inconnu',
                                        } }}
                                    </span>
                                </td>
                                <td><x-similarite-badge-admin :memoire="$memoire" /></td>
                                <td>{{ $memoire->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    <a class="admin-table-link" href="{{ route('responsable.depots.show', $memoire) }}">
                                        Consulter <i class="bi bi-arrow-up-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="admin-empty-state">
                                        <span class="admin-empty-icon"><i class="bi bi-cloud-upload"></i></span>
                                        <h3>Aucun dépôt pour le moment</h3>
                                        <p>Déposez un mémoire pour le soumettre au circuit de validation.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($memoires->hasPages())
                <div class="admin-panel-footer">
                    {{ $memoires->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection

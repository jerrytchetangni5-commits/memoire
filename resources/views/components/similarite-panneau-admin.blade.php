@props(['url'])
@php
    $seuil = (int) config('memoires.seuil_similarite', 20);
@endphp

{{-- Variante Bootstrap (espaces responsable / admin) du panneau de détection de plagiat.
     Mêmes attributs de données : le script resources/js/similarite.js est partagé. --}}
<section
    data-similarite
    data-similarite-url="{{ $url }}"
    data-similarite-seuil="{{ $seuil }}"
    data-similarite-classe-barre="progress-bar transition-all"
    data-similarite-classe-faible="bg-success"
    data-similarite-classe-moyenne="bg-warning"
    data-similarite-classe-forte="bg-danger"
    aria-labelledby="titre-similarite-admin"
    class="alert alert-light border mb-3"
>
    <h2 id="titre-similarite-admin" class="h6 fw-semibold mb-2">
        <i class="bi bi-shield-check me-1"></i> Détection de plagiat
    </h2>

    <p class="mb-1 small">
        Votre <strong>titre</strong> et votre <strong>résumé</strong> sont comparés automatiquement aux mémoires des
        années académiques précédentes. Au-delà de <strong>{{ $seuil }} %</strong> de similarité, le dépôt est
        <strong>rejeté automatiquement</strong>.
    </p>
    <p class="mb-3 small text-muted">
        Seuls le titre et le résumé sont analysés : le contenu du fichier PDF n’est jamais lu par la détection.
    </p>

    <div role="status" aria-live="polite">
        <p data-similarite-etat class="small mb-0">
            Renseignez le titre, le résumé et l’année académique pour lancer la vérification.
        </p>
    </div>

    <div data-similarite-resultat hidden class="mt-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <span class="fw-medium">Similarité estimée</span>
            <span data-similarite-score class="badge text-bg-light border font-monospace">—</span>
        </div>

        <div
            data-similarite-jauge
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="0"
            aria-label="Similarité estimée avec les mémoires des années précédentes"
            class="progress mt-2"
            style="height: 0.75rem;"
        >
            <div data-similarite-barre class="progress-bar bg-success" style="width: 0%;"></div>
        </div>

        <p data-similarite-detail class="small mt-2 mb-0"></p>
    </div>
</section>

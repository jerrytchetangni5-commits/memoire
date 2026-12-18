@props(['utilisateur' => ''])

{{-- Variante Bootstrap (espace responsable) du remplissage automatique à partir du PDF --}}
<section
    data-extraction
    data-extraction-utilisateur="{{ $utilisateur }}"
    aria-labelledby="titre-extraction-admin"
    class="alert alert-light border mb-3"
>
    <h2 id="titre-extraction-admin" class="h6 fw-semibold mb-2">
        <i class="bi bi-magic me-1"></i> Remplissage automatique
    </h2>

    <p class="mb-1 small">
        Choisissez d’abord le fichier PDF : le <strong>titre</strong>, les <strong>auteurs</strong>, l’<strong>encadreur</strong>,
        l’<strong>année académique</strong>, les <strong>mots-clés</strong> et le <strong>résumé</strong> sont lus sur la page de garde
        et pré-remplis. Les champs déjà saisis ne sont jamais écrasés.
    </p>
    <p class="mb-3 small text-muted">
        Le document est analysé dans le navigateur : il n’est envoyé à aucun service externe.
    </p>

    <div class="mb-3">
        <label class="admin-form-label" for="fichier">Fichier PDF</label>
        <input class="form-control admin-form-control @error('fichier') is-invalid @enderror" id="fichier" name="fichier" type="file" accept="application/pdf,.pdf" required>
        <p class="admin-form-help">PDF uniquement, 20 Mo maximum. Le PDF doit contenir du texte (pas une simple image scannée).</p>
        @error('fichier') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <p data-extraction-etat role="status" aria-live="polite" class="small fw-medium mb-1"></p>
    <ul data-extraction-liste class="small mb-0"></ul>

    <button type="button" data-extraction-annuler hidden class="btn btn-sm btn-outline-secondary mt-2">
        Annuler le remplissage automatique
    </button>
</section>

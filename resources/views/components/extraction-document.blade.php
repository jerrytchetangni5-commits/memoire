@props(['utilisateur' => ''])
@php
    $champ = 'w-full rounded-lg border border-slate-500 bg-white px-3 text-base text-slate-900';
@endphp

{{-- Remplissage automatique du formulaire à partir du PDF (analyse locale par pdf.js) --}}
<section
    data-extraction
    data-extraction-utilisateur="{{ $utilisateur }}"
    aria-labelledby="titre-extraction"
    class="rounded-xl border border-slate-300 bg-slate-50 p-5 sm:p-6"
>
    <h2 id="titre-extraction" class="flex items-center gap-2 font-heading text-xl font-semibold">
        <x-icone name="file-text" class="size-5" />
        Remplissage automatique
    </h2>

    <p class="mt-2 text-sm leading-relaxed text-slate-700">
        Choisissez d’abord le fichier PDF : le <strong>titre</strong>, les <strong>auteurs</strong>, l’<strong>encadreur</strong>,
        l’<strong>année académique</strong>, les <strong>mots-clés</strong> et le <strong>résumé</strong> sont lus sur la page de garde
        et pré-remplis. Les champs déjà saisis ne sont jamais écrasés.
    </p>
    <p class="mt-1 text-sm text-slate-600">
        Le document est analysé dans votre navigateur : il n’est envoyé à aucun service externe.
    </p>

    <div class="mt-4">
        <label for="fichier" class="mb-1 block text-sm font-medium text-slate-800">Fichier du mémoire</label>
        <p id="fichier-aide" class="mb-2 text-sm text-slate-600">Format PDF, 20 Mo maximum. Le PDF doit contenir du texte (pas une simple image scannée).</p>
        <input
            id="fichier"
            name="fichier"
            type="file"
            accept="application/pdf,.pdf"
            required
            aria-describedby="fichier-aide @error('fichier') fichier-erreur @enderror"
            @error('fichier') aria-invalid="true" @enderror
            class="block w-full cursor-pointer rounded-lg border border-slate-500 bg-white text-sm text-slate-700 file:mr-4 file:h-12 file:cursor-pointer file:border-0 file:bg-slate-100 file:px-4 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-200"
        >
        @error('fichier')
            <p id="fichier-erreur" class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <p data-extraction-etat role="status" aria-live="polite" class="mt-3 text-sm font-medium text-slate-800"></p>
    <ul data-extraction-liste class="mt-2 space-y-1 text-sm text-slate-700"></ul>

    <button
        type="button"
        data-extraction-annuler
        hidden
        class="mt-3 inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg border border-slate-500 bg-white px-4 text-sm font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-100"
    >
        Annuler le remplissage automatique
    </button>
</section>

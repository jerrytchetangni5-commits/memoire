@props(['url'])
@php
    $seuil = (int) config('memoires.seuil_similarite', 20);
    $champ = 'w-full rounded-lg border border-slate-500 bg-white px-3 text-base text-slate-900';
@endphp

{{-- Panneau de détection de plagiat : même règle que le rejet automatique serveur --}}
<section
    data-similarite
    data-similarite-url="{{ $url }}"
    data-similarite-seuil="{{ $seuil }}"
    data-similarite-classe-barre="h-full w-full rounded-full transition-all duration-300"
    data-similarite-classe-faible="bg-green-600"
    data-similarite-classe-moyenne="bg-amber-500"
    data-similarite-classe-forte="bg-red-600"
    aria-labelledby="titre-similarite"
    class="rounded-xl border border-slate-300 bg-white p-5 sm:p-6"
>
    <h2 id="titre-similarite" class="flex items-center gap-2 font-heading text-xl font-semibold">
        <x-icone name="shield" class="size-5" />
        Détection de plagiat
    </h2>

    <p class="mt-2 text-sm leading-relaxed text-slate-700">
        Votre <strong>titre</strong> et votre <strong>résumé</strong> sont comparés automatiquement aux mémoires des
        années académiques précédentes. Au-delà de <strong>{{ $seuil }} %</strong> de similarité, le dépôt est
        <strong>rejeté automatiquement</strong>.
    </p>
    <p class="mt-1 text-sm text-slate-600">
        Seuls le titre et le résumé sont analysés : le contenu du fichier PDF n’est jamais lu par la détection.
    </p>

    <div class="mt-4" role="status" aria-live="polite">
        <p data-similarite-etat class="text-sm text-slate-700">
            Renseignez le titre, le résumé et l’année académique pour lancer la vérification.
        </p>
    </div>

    <div data-similarite-resultat hidden class="mt-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <span class="font-medium text-slate-800">Similarité estimée</span>
            <span data-similarite-score class="rounded-md border border-slate-300 bg-slate-50 px-2 py-1 font-mono text-slate-900">—</span>
        </div>

        <div
            data-similarite-jauge
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="0"
            aria-label="Similarité estimée avec les mémoires des années précédentes"
            class="h-3 w-full overflow-hidden rounded-full bg-slate-200"
        >
            <div data-similarite-barre class="h-full w-0 rounded-full bg-green-600 transition-all duration-300"></div>
        </div>

        <p data-similarite-detail class="text-sm text-slate-700"></p>
    </div>

    <noscript>
        <p class="mt-3 rounded-lg border border-slate-300 bg-slate-50 p-3 text-sm text-slate-700">
            La vérification en direct nécessite JavaScript. Elle est de toute façon appliquée à l’envoi du formulaire.
        </p>
    </noscript>
</section>

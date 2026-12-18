@props(['memoire'])
@php
    // Même seuil et même vocabulaire partout : dépôt, suivi, validation, catalogue interne
    $score = $memoire->similarite_score;
    $seuil = (int) config('memoires.seuil_similarite', 20);

    if (is_null($score)) {
        [$libelle, $icone, $classes] = ['Similarité non calculée', 'clock', 'border-slate-400 bg-slate-100 text-slate-800'];
    } elseif ($score > $seuil) {
        [$libelle, $icone, $classes] = [
            'Similarité excessive · '.number_format($score, 1, ',', ' ').' %',
            'circle-x',
            'border-red-500 bg-red-50 text-red-900',
        ];
    } elseif ($score > $seuil / 2) {
        [$libelle, $icone, $classes] = [
            'Similarité à surveiller · '.number_format($score, 1, ',', ' ').' %',
            'triangle-alert',
            'border-amber-500 bg-amber-50 text-amber-900',
        ];
    } else {
        [$libelle, $icone, $classes] = [
            'Similarité faible · '.number_format($score, 1, ',', ' ').' %',
            'circle-check',
            'border-green-600 bg-green-50 text-green-900',
        ];
    }
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-medium', $classes]) }}>
    <x-icone :name="$icone" class="size-4" />
    {{ $libelle }}
</span>

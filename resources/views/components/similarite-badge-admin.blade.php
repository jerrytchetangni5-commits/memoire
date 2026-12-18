@props(['memoire'])
@php
    // Variante Bootstrap du badge de similarité (espaces responsable / admin)
    $score = $memoire->similarite_score;
    $seuil = (int) config('memoires.seuil_similarite', 20);

    if (is_null($score)) {
        [$libelle, $classes] = ['Similarité non calculée', 'text-bg-secondary'];
    } elseif ($score > $seuil) {
        [$libelle, $classes] = ['Similarité excessive · '.number_format($score, 1, ',', ' ').' %', 'text-bg-danger'];
    } elseif ($score > $seuil / 2) {
        [$libelle, $classes] = ['Similarité à surveiller · '.number_format($score, 1, ',', ' ').' %', 'text-bg-warning'];
    } else {
        [$libelle, $classes] = ['Similarité faible · '.number_format($score, 1, ',', ' ').' %', 'text-bg-success'];
    }
@endphp
<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>{{ $libelle }}</span>

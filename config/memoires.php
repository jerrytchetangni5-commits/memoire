<?php

return [
    // Prix fixe de l'accès (lecture + téléchargement) pour un visiteur externe, en FCFA
    'prix_acces' => 500,
    'devise' => 'FCFA',

    // Seuil de similarité (en %) au-delà duquel un dépôt est rejeté automatiquement.
    // Sert au rejet (MemoireDepotService) et à l'affichage côté frontend.
    'seuil_similarite' => 20,

    // Binaire Node utilisé pour générer les pages de garde (couvertures du catalogue)
    'node' => env('MEMOIRES_NODE', 'node'),
];

<?php

namespace App\Services;

use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireRejeteNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use RuntimeException;

class MemoireDepotService
{
    public function __construct(
        private readonly SimilariteService $similarite,
        private readonly CouvertureService $couvertures,
    ) {}

    public function deposer(
        User $deposant,
        array $donnees,
        UploadedFile $fichier,
        bool $telechargementAutorise,
    ): Memoire {
        $path = $fichier->store('memoires', 'local');

        if (! $path) {
            throw new RuntimeException('Le fichier du mémoire n’a pas pu être enregistré.');
        }

        $correspondance = $this->similarite->meilleureCorrespondance(
            $donnees['titre'],
            $donnees['resume'],
            (int) $donnees['annee_academique_id']
        );
        $seuilDepasse = ($correspondance['score'] ?? 0) > $this->similarite->seuil();

        $memoire = Memoire::create([
            ...Arr::except($donnees, ['fichier', 'telechargement_autorise']),
            'fichier' => $path,
            'user_id' => $deposant->id,
            'telechargement_autorise' => $telechargementAutorise,
            'similarite_score' => $correspondance['score'] ?? null,
            'memoire_similaire_id' => $correspondance['memoire_id'] ?? null,
            'statut' => $seuilDepasse ? 'rejete' : 'soumis',
            'motif_rejet' => $seuilDepasse
                ? sprintf(
                    'Rejet automatique : %.2f%% de similarité détectée avec le mémoire #%d.',
                    $correspondance['score'],
                    $correspondance['memoire_id']
                )
                : null,
            'date_validation' => $seuilDepasse ? now() : null,
        ]);

        if ($seuilDepasse) {
            $deposant->notify(new MemoireRejeteNotification($memoire));
        }

        // Page de garde pour le catalogue : une panne de rendu ne bloque jamais le dépôt
        $this->couvertures->generer($memoire);
        $memoire->refresh();

        return $memoire;
    }
}

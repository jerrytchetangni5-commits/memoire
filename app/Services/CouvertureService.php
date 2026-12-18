<?php

namespace App\Services;

use App\Models\Memoire;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Génère la page de garde (page 1) d'un mémoire sous forme de JPEG.
 *
 * Le rendu est fait localement par pdfjs-dist (Node) : le fichier PDF reste
 * sur le disque privé, seule la miniature est publiée dans le catalogue.
 * Une panne de génération ne doit jamais bloquer un dépôt : les erreurs sont
 * journalisées, puis « php artisan memoires:couvertures » rattrape.
 */
class CouvertureService
{
    public const DOSSIER = 'couvertures';

    /** Le rendu est-il possible sur cette machine (Node + script de rendu) ? */
    public function estDisponible(): bool
    {
        static $disponible = null;

        if ($disponible !== null) {
            return $disponible;
        }

        if (! is_file($this->script())) {
            return $disponible = false;
        }

        $test = new Process([$this->binaireNode(), '--version']);
        $test->setTimeout(15);

        try {
            $test->run();
        } catch (\Throwable) {
            return $disponible = false;
        }

        return $disponible = $test->isSuccessful();
    }

    public function cheminAbsolu(Memoire $memoire): string
    {
        return storage_path('app/private/'.self::DOSSIER.'/'.$memoire->id.'.jpg');
    }

    public function existe(Memoire $memoire): bool
    {
        return is_file($this->cheminAbsolu($memoire));
    }

    /** Génère et enregistre la couverture d'un seul mémoire. */
    public function generer(Memoire $memoire): bool
    {
        return $this->genererPlusieurs([$memoire])[$memoire->id]['ok'] ?? false;
    }

    /**
     * Génère plusieurs couvertures en un seul appel Node.
     *
     * @param  iterable<Memoire>  $memoires
     * @return array<int, array{ok: bool, erreur?: string}>
     */
    public function genererPlusieurs(iterable $memoires): array
    {
        $jobs = [];

        foreach ($memoires as $memoire) {
            $source = Storage::disk('local')->path($memoire->fichier);

            if (! is_file($source)) {
                $this->tracer($memoire, 'fichier PDF introuvable : '.$memoire->fichier);

                continue;
            }

            // Un fichier factice (tests) ou corrompu n'a pas la signature PDF : inutile de lancer Node
            $entete = (string) @file_get_contents($source, false, null, 0, 5);

            if (! str_starts_with($entete, '%PDF')) {
                $this->tracer($memoire, 'fichier sans signature PDF : '.$memoire->fichier);

                continue;
            }

            $jobs[] = [
                'id' => $memoire->id,
                'chemin' => $source,
                'sortie' => $this->cheminAbsolu($memoire),
            ];
        }

        if ($jobs === []) {
            return [];
        }

        if (! $this->estDisponible()) {
            $this->tracer(null, 'rendu indisponible : Node.js ou scripts/generer-couvertures.mjs absent.');

            return [];
        }

        $process = new Process([$this->binaireNode(), $this->script()]);
        $process->setInput(json_encode($jobs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $process->setTimeout(60 + (10 * count($jobs)));

        try {
            $process->run();
        } catch (ProcessFailedException|\Throwable $e) {
            $this->tracer(null, 'échec du rendu : '.$e->getMessage());

            return [];
        }

        if (! $process->isSuccessful()) {
            $this->tracer(null, 'échec du rendu : '.trim($process->getErrorOutput()));

            return [];
        }

        $resultats = json_decode($process->getOutput(), true);

        if (! is_array($resultats)) {
            $this->tracer(null, 'sortie de rendu illisible.');

            return [];
        }

        $parId = [];
        $aMettreAJour = [];

        foreach ($resultats as $resultat) {
            $parId[(int) ($resultat['id'] ?? 0)] = $resultat;

            if (($resultat['ok'] ?? false) === true) {
                $aMettreAJour[(int) $resultat['id']] = self::DOSSIER.'/'.(int) $resultat['id'].'.jpg';
            } else {
                $this->tracer(null, 'mémoire #'.($resultat['id'] ?? '?').' : '.($resultat['erreur'] ?? 'erreur inconnue'));
            }
        }

        // Une requête par mémoire : les modèles Eloquent ne portent pas tous la couverture
        foreach ($aMettreAJour as $id => $chemin) {
            Memoire::whereKey($id)->update(['couverture' => $chemin]);
        }

        return $parId;
    }

    public function script(): string
    {
        return base_path('scripts/generer-couvertures.mjs');
    }

    private function binaireNode(): string
    {
        return (string) (config('memoires.node') ?: 'node');
    }

    private function tracer(?Memoire $memoire, string $message): void
    {
        Log::warning('Couverture : '.$message, $memoire ? ['memoire_id' => $memoire->id] : []);
    }
}

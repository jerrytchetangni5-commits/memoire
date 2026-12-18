<?php

namespace App\Console\Commands;

use App\Models\Memoire;
use App\Services\CouvertureService;
use Illuminate\Console\Command;

/**
 * Génère les pages de garde affichées dans le catalogue.
 *
 *   php artisan memoires:couvertures            # seulement les manquantes
 *   php artisan memoires:couvertures --force    # tout régénérer
 *   php artisan memoires:couvertures --id=12    # un seul mémoire
 */
class GenererCouvertures extends Command
{
    protected $signature = 'memoires:couvertures
                            {--force : Régénérer même les couvertures déjà présentes}
                            {--id= : Ne traiter qu’un mémoire (identifiant)}
                            {--limite=200 : Nombre maximum de mémoires traités}';

    protected $description = 'Génère la page de garde (page 1) des mémoires pour le catalogue';

    public function handle(CouvertureService $couvertures): int
    {
        if (! $couvertures->estDisponible()) {
            $this->error('Rendu indisponible : installez Node.js puis « npm install » (pdfjs-dist, @napi-rs/canvas).');
            $this->line('Le script attendu est scripts/generer-couvertures.mjs ; le binaire Node se règle avec MEMOIRES_NODE dans .env.');

            return self::FAILURE;
        }

        $requete = Memoire::query()->orderBy('id');

        if ($this->option('id')) {
            $requete->whereKey((int) $this->option('id'));
        }

        $limite = max(1, (int) $this->option('limite'));

        $memoires = $requete
            ->limit($limite)
            ->get()
            ->filter(fn (Memoire $memoire) => $this->option('force')
                || ! $memoire->couverture
                || ! $couvertures->existe($memoire));

        if ($memoires->isEmpty()) {
            $this->info('Toutes les couvertures sont déjà générées.');

            return self::SUCCESS;
        }

        $this->line($memoires->count().' couverture(s) à générer…');

        $resultats = $couvertures->genererPlusieurs($memoires);
        $reussies = collect($resultats)->where('ok', true)->count();
        $echouees = $memoires->count() - $reussies;

        $this->info("Couvertures générées : {$reussies}");

        if ($echouees > 0) {
            $this->warn("En échec : {$echouees} (détail dans storage/logs/laravel.log).");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

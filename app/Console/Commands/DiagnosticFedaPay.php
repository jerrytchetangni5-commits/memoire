<?php

namespace App\Console\Commands;

use App\Models\Memoire;
use App\Services\FedaPayService;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Vérifie la chaîne de paiement sans passer par le navigateur :
 * configuration → création d'une transaction → relecture de cette transaction.
 *
 *   php artisan fedapay:diagnostic
 */
class DiagnosticFedaPay extends Command
{
    protected $signature = 'fedapay:diagnostic
                            {--memoire= : Identifiant du mémoire à utiliser (par défaut : le premier publié)}
                            {--transaction= : Vérifier seulement une transaction existante}';

    protected $description = 'Diagnostique la configuration et la connexion FedaPay (aucun paiement réel)';

    public function handle(FedaPayService $fedapay): int
    {
        $this->line('Environnement : <info>'.(config('services.fedapay.sandbox') ? 'sandbox' : 'LIVE').'</info>');
        $this->line('Clé publique  : '.($this->masque(config('services.fedapay.public_key')) ?: '<error>absente</error>'));
        $this->line('Clé secrète   : '.($this->masque(config('services.fedapay.secret_key')) ?: '<error>absente</error>'));
        $this->line('Devise        : '.$fedapay->devise());
        $this->line('Prix          : '.$fedapay->montant().' '.config('memoires.devise'));

        // L'API et la page de paiement sont deux hotes distincts : le second tombe parfois
        $this->newLine();
        $this->controlerHote('API', $this->hoteApi());
        $this->controlerHote('page de paiement', $this->hoteCheckout());
        $this->controlerPrefixes();

        if (! $fedapay->estConfigure()) {
            $this->newLine();
            $this->error('Clés FedaPay incomplètes : renseignez FEDAPAY_PUBLIC_KEY et FEDAPAY_SECRET dans .env, puis « php artisan config:clear ».');

            return self::FAILURE;
        }

        $transactionId = $this->option('transaction');

        if (! $transactionId) {
            $memoire = $this->option('memoire')
                ? Memoire::find($this->option('memoire'))
                : Memoire::query()->valides()->first();

            if (! $memoire) {
                $this->error('Aucun mémoire publié à utiliser comme support de test (option --memoire).');

                return self::FAILURE;
            }

            $this->newLine();
            $this->line("Création d'une transaction de test pour le mémoire #{$memoire->id}…");

            try {
                $transactionId = $fedapay->creerTransaction($memoire);
            } catch (RuntimeException $e) {
                $this->error('Création impossible : '.$e->getMessage());

                if (str_contains($e->getMessage(), 'HTTP 401') || str_contains($e->getMessage(), 'HTTP 403')) {
                    $this->line('  Les cles sont refusees : verifiez FEDAPAY_SECRET (les deux cles doivent venir du meme compte).');
                }

                $this->aides();

                return self::FAILURE;
            }

            $this->info("Transaction créée : #{$transactionId}");

            // Le mémoire attendu n'est plus nécessaire : la vérification lit les métadonnées FedaPay
            $this->ligneDetails($transactionId, $fedapay);
            $this->newLine();
            $this->line('Ouvrez '.($this->urlCheckout()).' puis payez avec la référence #'.$transactionId.' en sandbox.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line("Vérification de la transaction #{$transactionId}…");

        if ($this->ligneDetails($transactionId, $fedapay) !== self::SUCCESS) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function ligneDetails(string $transactionId, FedaPayService $fedapay): int
    {
        try {
            $details = $fedapay->verifierTransaction($transactionId);
        } catch (RuntimeException $e) {
            $this->error('Vérification impossible : '.$e->getMessage());
            $this->aides();

            return self::FAILURE;
        }

        $this->table(
            ['Champ', 'Valeur'],
            [
                ['Statut', $details['statut']],
                ['Montant', $details['montant'].' '.$this->deviseDepuis($details)],
                ['Mémoire (métadonnée)', $details['memoire_id'] ?? '—'],
                ['Devise (métadonnée)', $details['devise'] ?? '—'],
            ]
        );

        if (in_array($details['statut'], ['approved', 'transferred'], true)) {
            $this->info('Statut accepté : le serveur délivrerait le code d’accès.');
        } else {
            $this->warn('Statut non payé pour l’instant : c’est normal avant le paiement. Le serveur refuse tant que FedaPay ne confirme pas « approved » ou « transferred ».');
        }

        return self::SUCCESS;
    }

    private function aides(): void
    {
        $this->newLine();
        $this->line('À vérifier :');
        $this->line('  • accès réseau à '.(config('services.fedapay.sandbox') ? 'sandbox-api.fedapay.com' : 'api.fedapay.com'));
        $this->line('  • clés sandbox (pk_sandbox_… / sk_sandbox_…) avec FEDAPAY_SANDBOX=true');
        $this->line('  • « php artisan config:clear » après tout changement de .env');
    }

    /**
     * Verifie qu'un hote FedaPay repond (connexion TCP + TLS, sans effet de bord).
     *
     * Un echec sur la page de paiement explique un paiement impossible a finaliser
     * meme quand l'API, elle, fonctionne.
     */
    private function controlerHote(string $libelle, string $hote): void
    {
        $debut = microtime(true);
        $connexion = @fsockopen('ssl://'.$hote, 443, $numeroErreur, $messageErreur, 5);
        $duree = (int) round((microtime(true) - $debut) * 1000);

        if ($connexion === false) {
            $this->line(sprintf(
                '<error>x</error> %s (%s) injoignable apres %d ms - %s',
                $libelle,
                $hote,
                $duree,
                $messageErreur ?: 'delai depasse'
            ));
            $this->line('  Un paiement ne peut pas aboutir tant que cet hote ne repond pas : ce n est pas lie a l application.');

            return;
        }

        fclose($connexion);

        $this->line(sprintf('<info>ok</info> %s (%s) joignable en %d ms', $libelle, $hote, $duree));
    }

    /**
     * Coherence des cles avec l'environnement : une cle Live en mode Sandbox (ou
     * l'inverse) est la cause la plus frequente d'un paiement qui ne s'ouvre pas.
     * L'acceptation reelle des cles est verifiee juste apres par la creation
     * d'une transaction de test.
     */
    private function controlerPrefixes(): void
    {
        $public = (string) config('services.fedapay.public_key');
        $secret = (string) config('services.fedapay.secret_key');
        $sandbox = (bool) config('services.fedapay.sandbox');
        $probleme = false;

        if ($sandbox && $public !== '' && ! str_contains($public, '_sandbox')) {
            $this->line('<error>x</error> FEDAPAY_PUBLIC_KEY n est pas une cle sandbox (pk_sandbox_...) alors que FEDAPAY_SANDBOX=true');
            $probleme = true;
        }

        if ($sandbox && $secret !== '' && ! str_contains($secret, '_sandbox')) {
            $this->line('<error>x</error> FEDAPAY_SECRET n est pas une cle sandbox (sk_sandbox_...) alors que FEDAPAY_SANDBOX=true');
            $probleme = true;
        }

        if (! $sandbox) {
            $this->line('<comment>!</comment> Mode LIVE : chaque paiement est un encaissement reel.');
        }

        if ($probleme) {
            $this->line('  Regenerez les cles dans app.fedapay.me > Developpeurs, puis « php artisan config:clear ».');
        }
    }

    private function hoteApi(): string
    {
        return config('services.fedapay.sandbox') ? 'sandbox-api.fedapay.com' : 'api.fedapay.com';
    }

    private function hoteCheckout(): string
    {
        return config('services.fedapay.sandbox') ? 'sandbox-checkout.fedapay.com' : 'checkout.fedapay.com';
    }

    private function urlCheckout(): string
    {
        return config('services.fedapay.sandbox')
            ? 'https://sandbox-checkout.fedapay.com'
            : 'https://checkout.fedapay.com';
    }

    private function deviseDepuis(array $details): string
    {
        return $details['devise'] ?? $this->fedapayDevise();
    }

    private function fedapayDevise(): string
    {
        return (string) config('services.fedapay.currency');
    }

    private function masque(mixed $valeur): string
    {
        $valeur = (string) $valeur;

        if ($valeur === '') {
            return '';
        }

        return substr($valeur, 0, 12).'…'.substr($valeur, -4).' ('.strlen($valeur).' caractères)';
    }
}

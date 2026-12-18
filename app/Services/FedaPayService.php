<?php

namespace App\Services;

use App\Models\Memoire;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FedaPayService
{
    private const URL_LIVE = 'https://api.fedapay.com';

    private const URL_SANDBOX = 'https://sandbox-api.fedapay.com';

    /** Montant de l'accès, fixé côté serveur (jamais par le navigateur). */
    public function montant(): int
    {
        return (int) config('memoires.prix_acces');
    }

    /** Libellé envoyé à FedaPay et réutilisé par le widget de paiement. */
    public function description(Memoire $memoire): string
    {
        return 'Accès au mémoire #'.$memoire->id;
    }

    /** Devise ISO (XOF) attendue par FedaPay et par la vérification serveur. */
    public function devise(): string
    {
        return (string) config('services.fedapay.currency');
    }

    public function estConfigure(): bool
    {
        return (bool) config('services.fedapay.public_key') && (bool) config('services.fedapay.secret_key');
    }

    /**
     * La page du widget intégré répond-elle ? (FedaPay héberge le widget et la page
     * de paiement directe sur deux services différents : l'un peut tomber sans l'autre.)
     *
     * Le résultat est mémorisé 5 minutes : une seule requête paie le test.
     */
    public function pagePaiementJoignable(): bool
    {
        if (app()->environment('testing')) {
            return ! (bool) config('services.fedapay.force_lien');
        }

        if ((bool) config('services.fedapay.force_lien')) {
            return false;
        }

        return Cache::remember('fedapay.page-paiement.joignable', now()->addMinutes(5), function (): bool {
            $hote = config('services.fedapay.sandbox') ? 'sandbox-checkout.fedapay.com' : 'checkout.fedapay.com';
            $connexion = @fsockopen('ssl://'.$hote, 443, $numero, $message, 2);

            if ($connexion === false) {
                return false;
            }

            fclose($connexion);

            return true;
        });
    }

    /**
     * Paiement de démonstration : permet de tester tout le parcours (code d'accès,
     * lecture, téléchargement) quand la page de paiement FedaPay est injoignable.
     * Jamais actif en production, même si FEDAPAY_DEMO=true traîne dans un .env.
     */
    public function demoActive(): bool
    {
        return (bool) config('services.fedapay.demo') && app()->environment(['local', 'testing']);
    }

    public function creerTransaction(Memoire $memoire): string
    {
        $secret = config('services.fedapay.secret_key');

        if (! $secret || ! config('services.fedapay.public_key')) {
            throw new RuntimeException('Clés FedaPay manquantes dans la configuration.');
        }

        $payload = [
            'description' => $this->description($memoire),
            'amount' => $this->montant(),
            'currency' => ['iso' => config('services.fedapay.currency')],
            'custom_metadata' => [
                'memoire_id' => (string) $memoire->id,
                'currency_iso' => config('services.fedapay.currency'),
            ],
        ];

        try {
            $response = $this->request($secret)
                ->post($this->baseUrl().'/v1/transactions', $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('FedaPay est injoignable : '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('FedaPay a répondu HTTP '.$response->status().' lors de la création du paiement.');
        }

        $transaction = $this->transactionData($response);
        $id = $transaction['id'] ?? null;

        if (! is_int($id) && (! is_string($id) || ! ctype_digit($id))) {
            throw new RuntimeException('FedaPay n’a pas retourné de référence de transaction exploitable.');
        }

        return (string) $id;
    }

    /**
     * Lien de paiement hébergé par FedaPay pour une transaction déjà créée.
     *
     * Indépendant de la page du widget : c'est la voie de secours quand
     * checkout.fedapay.com (ou sandbox-checkout.fedapay.com) ne répond pas.
     */
    public function lienPaiement(string $transactionId): string
    {
        $secret = config('services.fedapay.secret_key');

        if (! $secret) {
            throw new RuntimeException('Clé secrète FedaPay manquante dans la configuration.');
        }

        if (! ctype_digit($transactionId)) {
            throw new RuntimeException('Référence de transaction FedaPay invalide.');
        }

        try {
            $response = $this->request($secret)
                ->post($this->baseUrl().'/v1/transactions/'.$transactionId.'/token');
        } catch (ConnectionException $e) {
            throw new RuntimeException('FedaPay est injoignable : '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('FedaPay a répondu HTTP '.$response->status().' lors de la création du lien de paiement.');
        }

        $donnees = $response->json();
        $url = is_array($donnees) ? ($donnees['url'] ?? null) : null;

        if ($url === null && is_array($donnees) && isset($donnees['token']) && is_array($donnees['token'])) {
            $url = $donnees['token']['url'] ?? null;
        }

        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('FedaPay n’a pas renvoyé de lien de paiement exploitable.');
        }

        return $url;
    }

    /**
     * @return array{statut: string, montant: int, transaction_id: string, memoire_id: ?string, devise: ?string}
     */
    public function verifierTransaction(string $transactionId): array
    {
        $secret = config('services.fedapay.secret_key');

        if (! $secret) {
            throw new RuntimeException('Clé secrète FedaPay manquante dans la configuration.');
        }

        if (! ctype_digit($transactionId)) {
            throw new RuntimeException('Numéro de reçu FedaPay invalide.');
        }

        try {
            // La lecture est sans effet de bord : deux nouvelles tentatives sont sans risque
            $response = $this->request($secret)
                ->retry(2, 400)
                ->get($this->baseUrl().'/v1/transactions/'.$transactionId);
        } catch (ConnectionException $e) {
            throw new RuntimeException('FedaPay est injoignable : '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('FedaPay a répondu HTTP '.$response->status().' lors de la vérification du paiement.');
        }

        $transaction = $this->transactionData($response);
        $metadata = $transaction['custom_metadata'] ?? null;
        $id = $transaction['id'] ?? null;

        return [
            'statut' => strtolower((string) ($transaction['status'] ?? 'inconnu')),
            'montant' => (int) ($transaction['amount'] ?? 0),
            'transaction_id' => is_int($id) || is_string($id) ? (string) $id : '',
            'memoire_id' => is_array($metadata) && isset($metadata['memoire_id'])
                ? (string) $metadata['memoire_id']
                : null,
            'devise' => is_array($metadata) && isset($metadata['currency_iso'])
                ? (string) $metadata['currency_iso']
                : null,
        ];
    }

    private function request(string $secret): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->withToken($secret)
            ->timeout(20);
    }

    private function baseUrl(): string
    {
        return config('services.fedapay.sandbox') ? self::URL_SANDBOX : self::URL_LIVE;
    }

    private function transactionData(Response $response): array
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Réponse FedaPay illisible (HTTP '.$response->status().').');
        }

        $transaction = $data['v1/transaction'] ?? $data['transaction'] ?? $data;

        if (! is_array($transaction)) {
            throw new RuntimeException('Réponse FedaPay sans données de transaction.');
        }

        return $transaction;
    }
}

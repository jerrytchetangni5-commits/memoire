<?php

namespace App\Services;

use App\Models\Memoire;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FedaPayService
{
    private const URL_LIVE = 'https://api.fedapay.com';

    private const URL_SANDBOX = 'https://sandbox-api.fedapay.com';

    public function creerTransaction(Memoire $memoire): string
    {
        $secret = config('services.fedapay.secret_key');

        if (! $secret || ! config('services.fedapay.public_key')) {
            throw new RuntimeException('Clés FedaPay manquantes dans la configuration.');
        }

        $payload = [
            'description' => 'Accès au mémoire #'.$memoire->id,
            'amount' => (int) config('memoires.prix_acces'),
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
     * @return array{statut: string, montant: int, transaction_id: string, memoire_id: ?string, devise: ?string}
     */
    public function verifierTransaction(string $transactionId): array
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
            ->timeout(15);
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

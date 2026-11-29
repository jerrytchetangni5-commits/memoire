<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaiementFedaPayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.fedapay.public_key' => 'pk_sandbox_test',
            'services.fedapay.secret_key' => 'sk_sandbox_test',
            'services.fedapay.sandbox' => true,
            'services.fedapay.currency' => 'XOF',
        ]);
    }

    public function test_transaction_is_created_with_server_price_and_memory_metadata(): void
    {
        $memoire = $this->createMemoire();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['id' => 13579], 201),
        ]);

        $this->postJson(route('public.paiement.transaction', $memoire))
            ->assertOk()
            ->assertJsonPath('transaction_id', '13579');

        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://sandbox-api.fedapay.com/v1/transactions'
            && $request->hasHeader('Authorization', 'Bearer sk_sandbox_test')
            && $request->data()['amount'] === 500
            && $request->data()['currency'] === ['iso' => 'XOF']
            && $request->data()['custom_metadata'] === [
                'memoire_id' => (string) $memoire->id,
                'currency_iso' => 'XOF',
            ]);
    }

    public function test_approved_transaction_is_verified_and_grants_access_once(): void
    {
        $memoire = $this->createMemoire();
        Paiement::create([
            'memoire_id' => $memoire->id,
            'prestataire' => 'kkiapay',
            'transaction_id' => '13579',
            'montant' => 500,
            'statut' => Paiement::ECHOUE,
        ]);
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/13579' => Http::response([
                'id' => 13579,
                'status' => 'approved',
                'amount' => 500,
                'custom_metadata' => [
                    'memoire_id' => (string) $memoire->id,
                    'currency_iso' => 'XOF',
                ],
            ]),
        ]);

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '13579'])
            ->assertRedirect(route('public.catalogue.show', $memoire))
            ->assertSessionHas('jeton_acces');

        $this->assertDatabaseHas('paiements', [
            'memoire_id' => $memoire->id,
            'prestataire' => 'fedapay',
            'transaction_id' => '13579',
            'montant' => 500,
            'statut' => Paiement::REUSSI,
        ]);
        $this->assertDatabaseCount('paiements', 2);

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '13579'])
            ->assertSessionHasErrors('transaction_id');

        Http::assertSentCount(1);
    }

    public function test_transaction_for_another_memory_or_currency_cannot_grant_access(): void
    {
        $memoire = $this->createMemoire();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/13579' => Http::response([
                'id' => 13579,
                'status' => 'approved',
                'amount' => 500,
                'custom_metadata' => [
                    'memoire_id' => (string) ($memoire->id + 1),
                    'currency_iso' => 'XOF',
                ],
            ]),
            'sandbox-api.fedapay.com/v1/transactions/24680' => Http::response([
                'id' => 24680,
                'status' => 'approved',
                'amount' => 500,
                'custom_metadata' => [
                    'memoire_id' => (string) $memoire->id,
                    'currency_iso' => 'EUR',
                ],
            ]),
        ]);

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '13579'])
            ->assertSessionHasErrors('transaction_id');

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '24680'])
            ->assertSessionHasErrors('transaction_id');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_manual_payment_verification_requires_only_digits_in_receipt_number(): void
    {
        $memoire = $this->createMemoire();

        $this->followingRedirects()
            ->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => 'FEDAR-552573'])
            ->assertOk()
            ->assertSee('Le numéro du reçu FedaPay doit contenir uniquement des chiffres.')
            ->assertSee('<details class="mt-6 border-t border-slate-300 pt-4" open>', false)
            ->assertSee('value="FEDAR-552573"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="aide-numero-recu erreur-transaction"', false);

        Http::assertNothingSent();
    }

    public function test_pending_or_underpaid_transaction_does_not_grant_access(): void
    {
        $memoire = $this->createMemoire();
        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/13579' => Http::response([
                'id' => 13579,
                'status' => 'pending',
                'amount' => 500,
                'custom_metadata' => [
                    'memoire_id' => (string) $memoire->id,
                    'currency_iso' => 'XOF',
                ],
            ]),
        ]);

        $this->followingRedirects()
            ->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '13579'])
            ->assertOk()
            ->assertSee('<details class="mt-6 border-t border-slate-300 pt-4" open>', false)
            ->assertSee('value="13579"', false);
        $this->assertDatabaseCount('paiements', 0);

        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/24680' => Http::response([
                'id' => 24680,
                'status' => 'approved',
                'amount' => 499,
                'custom_metadata' => [
                    'memoire_id' => (string) $memoire->id,
                    'currency_iso' => 'XOF',
                ],
            ]),
        ]);

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.store', $memoire), ['transaction_id' => '24680'])
            ->assertSessionHasErrors('transaction_id');

        $this->assertDatabaseHas('paiements', [
            'prestataire' => 'fedapay',
            'transaction_id' => '24680',
            'statut' => Paiement::ECHOUE,
            'jeton_hash' => null,
        ]);
    }

    public function test_catalogue_uses_fedapay_checkout_with_public_key_only(): void
    {
        $memoire = $this->createMemoire();

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee('https://cdn.fedapay.com/checkout.js?v=1.1.7')
            ->assertSee('Numéro du reçu FedaPay, chiffres uniquement.')
            ->assertSee('Pour un reçu comme FEDAR-12345, saisissez 12345.')
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('pattern="[0-9]+"', false)
            ->assertSee('pk_sandbox_test')
            ->assertDontSee('sk_sandbox_test');
    }

    private function createMemoire(): Memoire
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $student = User::factory()->create(['role' => 'etudiant', 'actif' => true]);

        return Memoire::create([
            'titre' => 'Mémoire pour tester FedaPay',
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'valide',
        ]);
    }
}

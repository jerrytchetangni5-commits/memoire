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

/**
 * Voie de secours quand le widget FedaPay ne s'ouvre pas : la page de paiement
 * hébergée (/v1/transactions/{id}/token) puis la vérification au retour.
 */
class PaiementLienFedapayTest extends TestCase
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

    public function test_the_hosted_payment_link_redirects_and_remembers_the_transaction(): void
    {
        $memoire = $this->createMemoire();

        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['id' => 24680], 201),
            'sandbox-api.fedapay.com/v1/transactions/24680/token' => Http::response([
                'token' => 'jeton-de-test',
                'url' => 'https://sandbox-process.fedapay.com/jeton-de-test',
            ], 200),
        ]);

        $reponse = $this->get(route('public.paiement.lien', $memoire));

        $reponse->assertRedirect('https://sandbox-process.fedapay.com/jeton-de-test');
        $reponse->assertSessionHas('paiement_en_cours', [
            'memoire_id' => $memoire->id,
            'transaction_id' => '24680',
        ]);

        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://sandbox-api.fedapay.com/v1/transactions/24680/token');
    }

    public function test_the_link_is_refused_for_a_memoire_that_is_not_published(): void
    {
        $memoire = $this->createMemoire(['statut' => 'soumis']);

        Http::fake();

        $this->get(route('public.paiement.lien', $memoire))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_a_feda_pay_failure_keeps_the_user_on_the_page(): void
    {
        $memoire = $this->createMemoire();

        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions' => Http::response(['id' => 24680], 201),
            'sandbox-api.fedapay.com/v1/transactions/24680/token' => Http::response(['message' => 'nope'], 500),
        ]);

        $this->from(route('public.catalogue.show', $memoire))
            ->get(route('public.paiement.lien', $memoire))
            ->assertRedirect(route('public.catalogue.show', $memoire))
            ->assertSessionHasErrors('transaction_id');
    }

    public function test_returning_from_the_payment_page_verifies_and_opens_the_memoire(): void
    {
        $memoire = $this->createMemoire();

        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/24680' => Http::response([
                'id' => 24680,
                'status' => 'approved',
                'amount' => 500,
                'custom_metadata' => ['memoire_id' => (string) $memoire->id, 'currency_iso' => 'XOF'],
            ], 200),
        ]);

        $reponse = $this->withSession([
            'paiement_en_cours' => ['memoire_id' => $memoire->id, 'transaction_id' => '24680'],
        ])->post(route('public.paiement.verifier', $memoire));

        $reponse->assertRedirect(route('public.catalogue.show', $memoire))
            ->assertSessionHas('jeton_acces')
            ->assertSessionMissing('paiement_en_cours');

        $this->assertDatabaseHas('paiements', [
            'memoire_id' => $memoire->id,
            'prestataire' => 'fedapay',
            'transaction_id' => '24680',
            'statut' => Paiement::REUSSI,
        ]);
    }

    public function test_returning_before_payment_is_confirmed_keeps_access_closed(): void
    {
        $memoire = $this->createMemoire();

        Http::fake([
            'sandbox-api.fedapay.com/v1/transactions/24680' => Http::response([
                'id' => 24680,
                'status' => 'pending',
                'amount' => 500,
                'custom_metadata' => ['memoire_id' => (string) $memoire->id, 'currency_iso' => 'XOF'],
            ], 200),
        ]);

        $this->from(route('public.catalogue.show', $memoire))
            ->withSession([
                'paiement_en_cours' => ['memoire_id' => $memoire->id, 'transaction_id' => '24680'],
            ])
            ->post(route('public.paiement.verifier', $memoire))
            ->assertSessionHasErrors('transaction_id')
            ->assertSessionMissing('jeton_acces');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_verifying_without_a_pending_payment_explains_what_to_do(): void
    {
        $memoire = $this->createMemoire();

        Http::fake();

        $this->from(route('public.catalogue.show', $memoire))
            ->post(route('public.paiement.verifier', $memoire))
            ->assertSessionHasErrors('transaction_id');

        Http::assertNothingSent();
    }

    public function test_the_page_offers_the_hosted_payment_link_and_resumes_a_pending_payment(): void
    {
        $memoire = $this->createMemoire();

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee(route('public.paiement.lien', $memoire), false)
            ->assertDontSee('Paiement en cours');

        $this->withSession([
            'paiement_en_cours' => ['memoire_id' => $memoire->id, 'transaction_id' => '24680'],
        ])->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee('Paiement en cours (référence #24680)', false)
            ->assertSee(route('public.paiement.verifier', $memoire), false);
    }

    private function createMemoire(array $attributs = []): Memoire
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $etudiant = User::factory()->create(['role' => 'etudiant', 'actif' => true]);

        return Memoire::create([
            'titre' => 'Mémoire pour tester le lien de paiement',
            'resume' => 'Résumé de test',
            'user_id' => $etudiant->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'valide',
            ...$attributs,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\Paiement;
use App\Models\User;
use App\Services\FedaPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paiement de test (sans frais) : il permet de tester tout le parcours quand la page
 * de paiement FedaPay est injoignable, et ne doit JAMAIS exister en production.
 */
class PaiementDemonstrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_endpoint_is_absent_by_default(): void
    {
        config(['services.fedapay.demo' => false]);

        $memoire = $this->createMemoire();

        $this->post(route('public.paiement.demo', $memoire))->assertNotFound();
        $this->assertDatabaseCount('paiements', 0);
    }

    /**
     * Le garde-fou est le service : même avec l'option activée, l'environnement
     * production la neutralise, et le contrôleur renvoie alors 404 (test précédent).
     */
    public function test_demo_is_inactive_in_production_even_when_enabled(): void
    {
        config(['services.fedapay.demo' => true]);

        $this->assertTrue(app(FedaPayService::class)->demoActive());

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->assertFalse(app(FedaPayService::class)->demoActive());

        $this->app->detectEnvironment(fn (): string => 'testing');
        $this->assertTrue(app(FedaPayService::class)->demoActive());
    }

    public function test_demo_payment_delivers_a_working_access_code(): void
    {
        config(['services.fedapay.demo' => true]);

        $memoire = $this->createMemoire();

        $reponse = $this->post(route('public.paiement.demo', $memoire));

        $reponse->assertRedirect(route('public.catalogue.show', $memoire))
            ->assertSessionHas('jeton_acces');

        $code = $reponse->getSession()->get('jeton_acces');

        $this->assertDatabaseHas('paiements', [
            'memoire_id' => $memoire->id,
            'prestataire' => 'demo',
            'statut' => Paiement::REUSSI,
            'montant' => (int) config('memoires.prix_acces'),
        ]);

        // Le code affiché ouvre bien le mémoire, et il reste valable après rechargement
        $this->post(route('public.acces.store', $memoire), ['code' => $code])
            ->assertRedirect(route('public.catalogue.show', $memoire));

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee('data-pdf-reader', false);
    }

    public function test_the_page_explains_that_payment_is_not_configured_without_keys(): void
    {
        $memoire = $this->createMemoire();

        config([
            'services.fedapay.public_key' => null,
            'services.fedapay.secret_key' => null,
            'services.fedapay.demo' => false,
        ]);

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee('Le paiement en ligne n’est pas encore configuré')
            ->assertDontSee('Payer sur la page FedaPay');
    }

    public function test_payment_panel_shows_the_demo_button_only_in_demo_mode(): void
    {
        $memoire = $this->createMemoire();

        config(['services.fedapay.demo' => false]);
        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertDontSee('Paiement de test (sans frais)');

        config(['services.fedapay.demo' => true]);
        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee('Paiement de test (sans frais)')
            ->assertSee(route('public.paiement.demo', $memoire), false);
    }

    public function test_demo_is_never_offered_on_a_memoire_that_is_not_published(): void
    {
        config(['services.fedapay.demo' => true]);

        $memoire = $this->createMemoire(['statut' => 'soumis']);

        $this->post(route('public.paiement.demo', $memoire))->assertNotFound();
    }

    private function createMemoire(array $attributs = []): Memoire
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $etudiant = User::factory()->create(['role' => 'etudiant', 'actif' => true]);

        return Memoire::create([
            'titre' => 'Mémoire pour tester la démonstration',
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

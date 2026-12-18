<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La détection de plagiat doit être visible AVANT l'envoi du fichier :
 * l'endpoint renvoie le même score que celui qui décide du rejet automatique.
 */
class SimilariteFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_gets_the_similarity_score_for_the_text_being_typed(): void
    {
        [$user, $filiere, $anneePrecedente, $anneeCourante] = $this->contexte();
        $precedent = $this->memoire($filiere, $anneePrecedente->id, ['statut' => 'valide']);

        $response = $this->actingAs($user)->postJson(route('etudiant.depots.similarite'), [
            'titre' => 'Réseaux neuronaux adaptatifs',
            'resume' => 'Modélisation prédictive par apprentissage profond',
            'annee_academique_id' => $anneeCourante->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('seuil', (int) config('memoires.seuil_similarite'))
            ->assertJsonPath('depasse', true)
            ->assertJsonPath('memoire.id', $precedent->id)
            ->assertJsonPath('memoire.publie', true);

        $this->assertGreaterThan(90, $response->json('score'));
    }

    public function test_similarity_is_reported_below_the_threshold_for_an_original_text(): void
    {
        [$user, $filiere, $anneePrecedente, $anneeCourante] = $this->contexte();
        $this->memoire($filiere, $anneePrecedente->id, ['statut' => 'valide']);

        $response = $this->actingAs($user)->postJson(route('etudiant.depots.similarite'), [
            'titre' => 'Gestion des déchets plastiques à Cotonou',
            'resume' => 'Collecte, tri et valorisation des emballages par les PME locales.',
            'annee_academique_id' => $anneeCourante->id,
        ]);

        $response->assertOk()->assertJsonPath('depasse', false);
        $this->assertLessThan((int) config('memoires.seuil_similarite'), $response->json('score'));
    }

    public function test_the_title_of_an_unpublished_deposit_is_never_revealed(): void
    {
        [$user, $filiere, $anneePrecedente, $anneeCourante] = $this->contexte();
        $precedent = $this->memoire($filiere, $anneePrecedente->id, ['statut' => 'soumis']);

        $response = $this->actingAs($user)->postJson(route('etudiant.depots.similarite'), [
            'titre' => 'Réseaux neuronaux adaptatifs',
            'resume' => 'Modélisation prédictive par apprentissage profond',
            'annee_academique_id' => $anneeCourante->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('depasse', true)
            ->assertJsonPath('memoire.id', $precedent->id)
            ->assertJsonPath('memoire.titre', null)
            ->assertJsonPath('memoire.publie', false);
    }

    public function test_the_deposit_form_shows_the_plagiarism_panel(): void
    {
        [$user] = $this->contexte();

        $this->actingAs($user)
            ->get(route('etudiant.depots.create'))
            ->assertOk()
            ->assertSee('Détection de plagiat')
            ->assertSee(route('etudiant.depots.similarite'), false)
            ->assertSee('rejeté automatiquement');
    }

    public function test_the_responsable_deposit_form_shows_the_plagiarism_panel(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        AnneeAcademique::create(['libelle' => '2025-2026']);

        $responsable = User::factory()->create([
            'role' => 'responsable',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);

        $this->actingAs($responsable)
            ->get(route('responsable.depots.create'))
            ->assertOk()
            ->assertSee('Détection de plagiat')
            ->assertSee(route('responsable.depots.similarite'), false);
    }

    /**
     * @return array{0: User, 1: Filiere, 2: AnneeAcademique, 3: AnneeAcademique}
     */
    private function contexte(): array
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $anneePrecedente = AnneeAcademique::create(['libelle' => '2024-2025']);
        $anneeCourante = AnneeAcademique::create(['libelle' => '2025-2026']);

        $user = User::factory()->create([
            'role' => 'etudiant',
            'matricule' => '12345678',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);

        return [$user, $filiere, $anneePrecedente, $anneeCourante];
    }

    private function memoire(Filiere $filiere, int $anneeId, array $attributs = []): Memoire
    {
        return Memoire::create([
            'titre' => 'Réseaux neuronaux adaptatifs',
            'resume' => 'Modélisation prédictive par apprentissage profond',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $anneeId,
            'fichier' => 'memoires/precedent.pdf',
            ...$attributs,
        ]);
    }
}

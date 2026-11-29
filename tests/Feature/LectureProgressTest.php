<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\Paiement;
use App\Models\User;
use App\Services\AccesMemoireService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LectureProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_reading_progress_is_saved_and_loaded_with_the_memoire(): void
    {
        $student = User::factory()->create(['role' => 'etudiant', 'actif' => true]);
        $memoire = $this->createMemoire($student);

        $this->actingAs($student)
            ->postJson(route('public.memoires.progression.store', $memoire), [
                'page_number' => 7,
                'position_x' => 12.5,
                'position_y' => 248.75,
            ])
            ->assertOk();

        $this->assertDatabaseHas('lecture_progress', [
            'memoire_id' => $memoire->id,
            'user_id' => $student->id,
            'paiement_id' => null,
            'page_number' => 7,
            'position_x' => 12.5,
            'position_y' => 248.75,
        ]);

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertViewHas('progression', fn ($progression): bool => $progression?->page_number === 7);
    }

    public function test_paid_reader_progress_is_saved_against_their_payment_code(): void
    {
        $memoire = $this->createMemoire();
        $code = 'ABCD-EFGH-IJKL-MNOP-QRST';
        $acces = app(AccesMemoireService::class);
        $paiement = Paiement::create([
            'memoire_id' => $memoire->id,
            'prestataire' => 'fedapay',
            'transaction_id' => 'transaction-progress-test',
            'montant' => 500,
            'statut' => Paiement::REUSSI,
            'jeton_hash' => $acces->hacher($code),
        ]);

        $this->withSession([
            "acces_memoires.{$memoire->id}" => $acces->normaliser($code),
        ])->postJson(route('public.memoires.progression.store', $memoire), [
            'page_number' => 12,
            'position_x' => 0,
            'position_y' => 470.25,
        ])->assertOk();

        $this->assertDatabaseHas('lecture_progress', [
            'memoire_id' => $memoire->id,
            'user_id' => null,
            'paiement_id' => $paiement->id,
            'page_number' => 12,
            'position_y' => 470.25,
        ]);

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertViewHas('progression', fn ($progression): bool => $progression?->page_number === 12);
    }

    public function test_reader_without_access_cannot_save_a_position(): void
    {
        $memoire = $this->createMemoire();

        $this->postJson(route('public.memoires.progression.store', $memoire), [
            'page_number' => 2,
            'position_x' => 0,
            'position_y' => 100,
        ])->assertNotFound();

        $this->assertDatabaseCount('lecture_progress', 0);
    }

    private function createMemoire(?User $student = null): Memoire
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $student ??= User::factory()->create(['role' => 'etudiant', 'actif' => true]);

        return Memoire::create([
            'titre' => 'Mémoire pour tester la reprise de lecture',
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'valide',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\Paiement;
use App\Models\User;
use App\Services\AccesMemoireService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemoireAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_submit_a_memoire_for_another_filiere(): void
    {
        $studentFiliere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $otherFiliere = Filiere::create(['code' => 'GEST', 'nom' => 'Gestion']);
        $student = $this->createStudent($studentFiliere);

        Sanctum::actingAs($student);

        $response = $this->postJson('/api/memoires', [
            'titre' => 'Mémoire test',
            'resume' => 'Résumé de test',
            'filiere_id' => $otherFiliere->id,
            'annee_academique_id' => $this->createAnnee()->id,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('filiere_id');
        $this->assertDatabaseCount('memoires', 0);
    }

    public function test_student_cannot_favorite_a_memoire_that_is_not_published(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $student = $this->createStudent($filiere);
        $memoire = $this->createMemoire($student, $filiere, 'soumis');

        Sanctum::actingAs($student);

        $this->postJson('/api/favoris', ['memoire_id' => $memoire->id])
            ->assertNotFound();

        $this->assertDatabaseCount('favoris', 0);
    }

    public function test_public_catalogue_renders_a_memoire_without_a_student_account(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $memoire = Memoire::create([
            'titre' => 'Mémoire sans compte étudiant',
            'resume' => 'Résumé de test',
            'user_id' => null,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $this->createAnnee()->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'valide',
        ]);

        $this->get(route('public.catalogue.index'))
            ->assertOk()
            ->assertSeeText($memoire->titre);

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSeeText($memoire->titre);
    }

    public function test_paid_external_reader_can_read_but_cannot_download(): void
    {
        Storage::fake('local');
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $memoire = $this->createValidMemoire($filiere);
        Storage::disk('local')->put($memoire->fichier, '%PDF-test');

        $jeton = 'TEST-TOKEN-1234';
        Paiement::create([
            'memoire_id' => $memoire->id,
            'prestataire' => 'fedapay',
            'transaction_id' => '13579',
            'montant' => 500,
            'statut' => Paiement::REUSSI,
            'jeton_hash' => app(AccesMemoireService::class)->hacher($jeton),
        ]);

        $this->withSession(["acces_memoires.{$memoire->id}" => $jeton])
            ->get(route('public.memoires.lecture', $memoire))
            ->assertOk();

        $this->withSession(["acces_memoires.{$memoire->id}" => $jeton])
            ->get(route('public.memoires.telechargement', $memoire))
            ->assertForbidden();
    }

    public function test_connected_student_can_download_even_when_memoire_download_flag_is_off(): void
    {
        Storage::fake('local');
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $memoire = $this->createValidMemoire($filiere);
        Storage::disk('local')->put($memoire->fichier, '%PDF-test');

        $student = $this->createStudent($filiere);
        $student->update(['matricule' => '12345678']);

        $this->actingAs($student)
            ->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSeeText('Télécharger le PDF');

        $this->actingAs($student)
            ->get(route('public.memoires.telechargement', $memoire))
            ->assertOk();

        Sanctum::actingAs($student);
        $this->getJson('/api/memoires/'.$memoire->id.'/telechargement')
            ->assertOk();

        $responsable = User::create([
            'nom' => 'Boss',
            'prenom' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'password',
            'role' => 'responsable',
            'actif' => true,
        ]);

        $this->actingAs($responsable)
            ->get(route('public.memoires.telechargement', $memoire))
            ->assertForbidden();
    }

    private function createValidMemoire(Filiere $filiere): Memoire
    {
        return Memoire::create([
            'titre' => 'Mémoire accessible',
            'resume' => 'Résumé de test',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $this->createAnnee()->id,
            'fichier' => 'memoires/acces-test.pdf',
            'statut' => 'valide',
            'telechargement_autorise' => false,
        ]);
    }

    private function createStudent(Filiere $filiere): User
    {
        return User::create([
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'password',
            'role' => 'etudiant',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);
    }

    private function createAnnee(): AnneeAcademique
    {
        return AnneeAcademique::create(['libelle' => '2025-2026']);
    }

    private function createMemoire(User $student, Filiere $filiere, string $statut): Memoire
    {
        return Memoire::create([
            'titre' => 'Mémoire test',
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $this->createAnnee()->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => $statut,
        ]);
    }
}

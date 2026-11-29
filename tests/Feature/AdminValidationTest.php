<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireRejeteNotification;
use App\Notifications\MemoireValideNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_access_or_process_any_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'actif' => true]);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $student = $this->createStudent($filiere);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);

        Storage::fake('local');
        Storage::disk('local')->put('memoires/test.pdf', '%PDF-1.4 test');
        $memoire = $this->createMemoire($student, $filiere, $annee, 'soumis', 'Dossier soumis');

        $this->actingAs($admin)
            ->get(route('responsable.validations.index'))
            ->assertForbidden();

        $this->get(route('responsable.validations.show', $memoire))->assertForbidden();
        $this->get(route('responsable.validations.fichier', $memoire))->assertForbidden();
        $this->patch(route('responsable.validations.en-verification', $memoire))->assertForbidden();
        $this->patch(route('responsable.validations.valider', $memoire))->assertForbidden();
        $this->patch(route('responsable.validations.rejeter', $memoire), [
            'motif_rejet' => 'Motif de test',
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/validation/memoires')->assertForbidden();
        $this->getJson('/api/responsable/memoires')->assertForbidden();
        $this->patchJson("/api/validation/memoires/{$memoire->id}/valider")->assertForbidden();
    }

    public function test_responsable_sees_and_opens_memoires_from_all_filieres(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $autreFiliere = Filiere::create(['code' => 'GEST', 'nom' => 'Gestion']);
        $responsable = User::factory()->create([
            'role' => 'responsable',
            'actif' => true,
        ]);
        $student = $this->createStudent($filiere);
        $autreStudent = $this->createStudent($autreFiliere, '87654321');
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $visibleMemoire = $this->createMemoire($student, $filiere, $annee, 'soumis', 'Dossier de ma filière');
        $hiddenMemoire = $this->createMemoire($autreStudent, $autreFiliere, $annee, 'soumis', 'Dossier hors filière');

        $this->actingAs($responsable)
            ->get(route('responsable.validations.index'))
            ->assertOk()
            ->assertViewHas('memoires', fn ($memoires): bool => $memoires->total() === 2)
            ->assertSeeText($visibleMemoire->titre)
            ->assertSeeText($hiddenMemoire->titre);

        $this->get(route('responsable.validations.show', $hiddenMemoire))->assertOk();
    }

    public function test_responsable_can_mark_and_validate_a_memoire_and_the_student_is_notified(): void
    {
        Notification::fake();
        $responsable = User::factory()->create(['role' => 'responsable', 'actif' => true]);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $student = $this->createStudent($filiere);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $memoire = $this->createMemoire($student, $filiere, $annee, 'soumis');

        $this->actingAs($responsable)
            ->patch(route('responsable.validations.en-verification', $memoire))
            ->assertRedirect(route('responsable.validations.show', $memoire));

        $this->assertDatabaseHas('memoires', ['id' => $memoire->id, 'statut' => 'en_verification']);

        $this->patch(route('responsable.validations.valider', $memoire))
            ->assertRedirect(route('responsable.validations.index'));

        $this->assertDatabaseHas('memoires', [
            'id' => $memoire->id,
            'statut' => 'valide',
            'valide_par' => $responsable->id,
        ]);
        $this->assertNotNull($memoire->fresh()->date_validation);
        Notification::assertSentTo($student, MemoireValideNotification::class);
    }

    public function test_rejection_requires_a_reason_and_notifies_the_student(): void
    {
        Notification::fake();
        $responsable = User::factory()->create(['role' => 'responsable', 'actif' => true]);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $student = $this->createStudent($filiere);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $memoire = $this->createMemoire($student, $filiere, $annee, 'soumis');

        $this->actingAs($responsable)
            ->from(route('responsable.validations.show', $memoire))
            ->patch(route('responsable.validations.rejeter', $memoire), ['motif_rejet' => ''])
            ->assertRedirect(route('responsable.validations.show', $memoire))
            ->assertSessionHasErrors('motif_rejet');

        $this->patch(route('responsable.validations.rejeter', $memoire), [
            'motif_rejet' => 'Le document déposé ne correspond pas à la version papier.',
        ])->assertRedirect(route('responsable.validations.index'));

        $this->assertDatabaseHas('memoires', [
            'id' => $memoire->id,
            'statut' => 'rejete',
            'motif_rejet' => 'Le document déposé ne correspond pas à la version papier.',
            'valide_par' => $responsable->id,
        ]);
        Notification::assertSentTo($student, MemoireRejeteNotification::class);
    }

    public function test_responsable_can_view_pending_pdf_and_api_validation_uses_the_same_rules(): void
    {
        Notification::fake();
        Storage::fake('local');
        Storage::disk('local')->put('memoires/test.pdf', '%PDF-1.4 test');

        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $responsable = User::factory()->create([
            'role' => 'responsable',
            'actif' => true,
        ]);
        $student = $this->createStudent($filiere);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $memoire = $this->createMemoire($student, $filiere, $annee, 'soumis');

        $this->actingAs($responsable)
            ->get(route('responsable.validations.fichier', $memoire))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Sanctum::actingAs($responsable);
        $this->patchJson("/api/validation/memoires/{$memoire->id}/valider")
            ->assertOk()
            ->assertJsonPath('memoire.statut', 'valide');

        Notification::assertSentTo($student, MemoireValideNotification::class);
    }

    public function test_responsable_without_a_filiere_can_access_the_validation_queue(): void
    {
        $responsable = User::factory()->create([
            'role' => 'responsable',
            'actif' => true,
        ]);

        $this->actingAs($responsable)
            ->get(route('responsable.validations.index'))
            ->assertOk()
            ->assertViewHas('memoires', fn ($memoires): bool => $memoires->total() === 0);
    }

    public function test_responsable_can_review_an_archive_without_a_student_account(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('memoires/archive.pdf', '%PDF-1.4 test');

        $responsable = User::factory()->create(['role' => 'responsable', 'actif' => true]);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $memoire = Memoire::create([
            'titre' => 'Archive sans compte étudiant',
            'resume' => 'Résumé de l’archive.',
            'auteur_nom' => 'Tchibozo',
            'auteur_prenom' => 'Nadège',
            'autres_auteurs' => 'Doe Jane',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/archive.pdf',
            'statut' => 'soumis',
        ]);

        $this->actingAs($responsable)
            ->get(route('responsable.validations.index'))
            ->assertOk()
            ->assertSeeText('Nadège Tchibozo')
            ->assertSeeText('Aucun compte étudiant associé');

        $this->get(route('responsable.validations.show', $memoire))
            ->assertOk()
            ->assertSeeText('Aucun compte associé à cette archive.')
            ->assertSeeText('Co-auteurs : Doe Jane')
            ->assertSee('data-pdf-reader', false)
            ->assertSee('data-progress-url=""', false)
            ->assertDontSee('data-pdf-previous', false)
            ->assertDontSee('data-pdf-page', false)
            ->assertDontSee('data-pdf-next', false)
            ->assertDontSeeText('La validation rendra ce mémoire consultable dans le catalogue.');
    }

    private function createStudent(Filiere $filiere, string $matricule = '12345678'): User
    {
        return User::create([
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'matricule' => $matricule,
            'email' => $matricule.'@example.com',
            'role' => 'etudiant',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);
    }

    private function createMemoire(
        User $student,
        Filiere $filiere,
        AnneeAcademique $annee,
        string $statut,
        ?string $titre = null,
    ): Memoire {
        return Memoire::create([
            'titre' => $titre ?? 'Mémoire '.$statut,
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => $statut,
        ]);
    }
}

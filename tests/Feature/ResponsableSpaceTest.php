<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireValideNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ResponsableSpaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_deposit_and_review_their_own_memoire(): void
    {
        Notification::fake();
        Storage::fake('local');

        $responsable = User::factory()->create([
            'role' => 'responsable',
            'filiere_id' => null,
            'actif' => true,
        ]);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);

        $this->actingAs($responsable)
            ->get(route('responsable.depots.create'))
            ->assertOk()
            ->assertSeeText('Déposer un mémoire')
            ->assertSeeText('Choisir une filière');

        $response = $this->actingAs($responsable)
            ->post(route('responsable.depots.store'), [
                'titre' => 'Mémoire du responsable',
                'resume' => 'Résumé du mémoire.',
                'mots_cles' => 'bibliothèque, numérique',
                'encadreur' => 'Encadreur test',
                'autres_auteurs' => 'Co-auteur',
                'filiere_id' => $filiere->id,
                'annee_academique_id' => $annee->id,
                'fichier' => UploadedFile::fake()->create('memoire.pdf', 20, 'application/pdf'),
                'telechargement_autorise' => '1',
            ]);

        $memoire = Memoire::where('titre', 'Mémoire du responsable')->firstOrFail();
        $response->assertRedirect(route('responsable.depots.show', $memoire));
        $this->assertDatabaseHas('memoires', [
            'id' => $memoire->id,
            'user_id' => $responsable->id,
            'filiere_id' => $filiere->id,
            'statut' => 'soumis',
            'telechargement_autorise' => true,
            'autres_auteurs' => 'Co-auteur',
        ]);
        Storage::disk('local')->assertExists($memoire->fichier);

        $this->get(route('responsable.depots.show', $memoire))
            ->assertOk()
            ->assertSeeText('Mémoire du responsable')
            ->assertSeeText('Lecture du PDF')
            ->assertSee('data-pdf-reader', false)
            ->assertSee('data-progress-url=""', false);

        $this->get(route('responsable.depots.index'))
            ->assertOk()
            ->assertSeeText('Mémoire du responsable');

        $this->get(route('responsable.validations.index'))
            ->assertOk()
            ->assertSeeText('Mémoire du responsable');

        $this->patch(route('responsable.validations.valider', $memoire))
            ->assertRedirect(route('responsable.validations.index'));

        $this->assertDatabaseHas('memoires', [
            'id' => $memoire->id,
            'statut' => 'valide',
            'valide_par' => $responsable->id,
        ]);
        Notification::assertSentTo($responsable, MemoireValideNotification::class);
    }

    public function test_responsable_can_only_view_their_own_deposit_history(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);
        $autreResponsable = User::factory()->create(['role' => 'responsable']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $memoire = Memoire::create([
            'titre' => 'Dépôt privé',
            'resume' => 'Résumé.',
            'user_id' => $autreResponsable->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/prive.pdf',
            'statut' => 'soumis',
        ]);

        $this->actingAs($responsable)
            ->get(route('responsable.depots.index'))
            ->assertOk()
            ->assertDontSeeText('Dépôt privé');

        $this->get(route('responsable.depots.show', $memoire))->assertForbidden();
    }

    public function test_responsable_cannot_manage_admin_referentials(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($responsable)
            ->get(route('admin.filieres.index'))
            ->assertForbidden();

        $this->get(route('admin.annees-academiques.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_staff_login_from_the_responsable_space(): void
    {
        $this->get(route('responsable.validations.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_responsable_can_submit_a_memoire_through_the_api_for_any_filiere(): void
    {
        Storage::fake('local');

        $responsable = User::factory()->create([
            'role' => 'responsable',
            'filiere_id' => null,
            'actif' => true,
        ]);
        $filiere = Filiere::create(['code' => 'GEST', 'nom' => 'Gestion']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);

        Sanctum::actingAs($responsable);
        $this->postJson('/api/memoires', [
            'titre' => 'Dépôt API responsable',
            'resume' => 'Résumé du mémoire.',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => UploadedFile::fake()->create('memoire.pdf', 20, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('memoire.statut', 'soumis')
            ->assertJsonPath('memoire.user_id', $responsable->id);
    }
}

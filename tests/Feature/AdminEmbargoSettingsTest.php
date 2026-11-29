<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\ApplicationSetting;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireValideNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminEmbargoSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_global_embargo_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.embargo.edit'))
            ->assertOk()
            ->assertSee('Durée de l’embargo (en jours)')
            ->assertSee('value="1"', false);

        $this->patch(route('admin.embargo.update'), ['embargo_duration_days' => 14])
            ->assertRedirect(route('admin.embargo.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('application_settings', [
            'id' => 1,
            'embargo_duration_days' => 14,
        ]);
    }

    public function test_only_admin_can_manage_global_embargo_duration(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($responsable)
            ->get(route('admin.embargo.edit'))
            ->assertForbidden();

        $this->patch(route('admin.embargo.update'), ['embargo_duration_days' => 7])
            ->assertForbidden();
    }

    public function test_embargo_duration_changes_apply_to_future_validations_only(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);
        $etudiant = User::factory()->create([
            'role' => 'etudiant',
            'filiere_id' => $filiere->id,
        ]);
        $responsable = User::factory()->create([
            'role' => 'responsable',
            'filiere_id' => $filiere->id,
        ]);

        $alreadyValidated = $this->createMemoire($etudiant, $filiere, $annee, [
            'statut' => 'valide',
            'date_validation' => now(),
            'date_embargo' => now()->addDay(),
        ]);
        $existingEmbargoDate = $alreadyValidated->date_embargo->copy();

        $toValidate = $this->createMemoire($etudiant, $filiere, $annee);

        $this->actingAs($admin)
            ->patch(route('admin.embargo.update'), ['embargo_duration_days' => 7])
            ->assertRedirect(route('admin.embargo.edit'));

        $this->assertTrue(
            $alreadyValidated->fresh()->date_embargo->equalTo($existingEmbargoDate),
            'Changing the global duration must not reschedule an existing embargo.'
        );

        $validationTime = now();
        Sanctum::actingAs($responsable);
        $this->patchJson("/api/validation/memoires/{$toValidate->id}/valider")
            ->assertOk()
            ->assertJsonPath('memoire.statut', 'valide');

        $this->assertEqualsWithDelta(
            7 * 86400,
            $toValidate->fresh()->date_embargo->timestamp - $validationTime->timestamp,
            2
        );

        Notification::assertSentTo($etudiant, MemoireValideNotification::class);
    }

    public function test_embargo_duration_must_be_a_non_negative_integer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.embargo.update'), ['embargo_duration_days' => -1])
            ->assertSessionHasErrors('embargo_duration_days');

        $this->patch(route('admin.embargo.update'), ['embargo_duration_days' => 1.5])
            ->assertSessionHasErrors('embargo_duration_days');

        $this->assertSame(1, ApplicationSetting::current()->embargo_duration_days);
    }

    private function createMemoire(
        User $etudiant,
        Filiere $filiere,
        AnneeAcademique $annee,
        array $attributes = [],
    ): Memoire {
        return Memoire::create($attributes + [
            'titre' => 'Mémoire test',
            'resume' => 'Résumé de test',
            'user_id' => $etudiant->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'soumis',
        ]);
    }
}

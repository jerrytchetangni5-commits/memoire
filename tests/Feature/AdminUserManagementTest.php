<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_student_and_staff_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $this->actingAs($admin);

        $this->post(route('admin.utilisateurs.store'), [
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane@example.com',
            'role' => 'etudiant',
            'matricule' => '12345678',
            'filiere_id' => $filiere->id,
        ])->assertRedirect(route('admin.utilisateurs.index'));

        $student = User::where('email', 'jane@example.com')->firstOrFail();
        $this->assertSame('etudiant', $student->role);
        $this->assertTrue($student->actif);
        $this->assertNull($student->password);

        $this->post(route('admin.utilisateurs.store'), [
            'nom' => 'Smith',
            'prenom' => 'John',
            'email' => 'john@example.com',
            'role' => 'responsable',
            'password' => 'Responsable123',
            'password_confirmation' => 'Responsable123',
        ])->assertRedirect(route('admin.utilisateurs.index'));

        $responsable = User::where('email', 'john@example.com')->firstOrFail();
        $this->assertSame('responsable', $responsable->role);
        $this->assertNull($responsable->filiere_id);
        $this->assertTrue(Hash::check('Responsable123', $responsable->password));
    }

    public function test_admin_can_activate_and_deactivate_another_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'etudiant',
            'actif' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.utilisateurs.statut', $student))
            ->assertRedirect()
            ->assertSessionHas('status', 'Le compte utilisateur a été activé.');

        $this->assertDatabaseHas('users', ['id' => $student->id, 'actif' => true]);

        $this->patch(route('admin.utilisateurs.statut', $student))
            ->assertRedirect()
            ->assertSessionHas('status', 'Le compte utilisateur a été désactivé.');

        $this->assertDatabaseHas('users', ['id' => $student->id, 'actif' => false]);
    }

    public function test_admin_can_delete_an_unlinked_account_and_sees_delete_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'etudiant']);

        $this->actingAs($admin)
            ->get(route('admin.utilisateurs.index'))
            ->assertOk()
            ->assertSee(route('admin.utilisateurs.destroy', $student))
            ->assertSee('Supprimer définitivement ce compte ?', false)
            ->assertDontSee('action="'.route('admin.utilisateurs.destroy', $admin).'"', false);

        $this->delete(route('admin.utilisateurs.destroy', $student))
            ->assertRedirect(route('admin.utilisateurs.index'))
            ->assertSessionHas('status', 'Le compte utilisateur a été supprimé.');

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_admin_cannot_delete_their_own_account_or_an_account_linked_to_memoires(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'etudiant']);
        $responsable = User::factory()->create(['role' => 'responsable']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);

        Memoire::create([
            'titre' => 'Mémoire déposé',
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => 'soumis',
        ]);
        Memoire::create([
            'titre' => 'Mémoire validé par le responsable',
            'resume' => 'Résumé de test',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/validated.pdf',
            'statut' => 'valide',
            'valide_par' => $responsable->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.utilisateurs.destroy', $admin))
            ->assertSessionHasErrors('user_action');

        $this->delete(route('admin.utilisateurs.destroy', $student))
            ->assertSessionHasErrors('user_action');

        $this->delete(route('admin.utilisateurs.destroy', $responsable))
            ->assertSessionHasErrors('user_action');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $student->id]);
        $this->assertDatabaseHas('users', ['id' => $responsable->id]);
    }

    public function test_admin_cannot_deactivate_their_own_account_and_inactive_admins_are_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.utilisateurs.statut', $admin))
            ->assertSessionHasErrors('user_action');

        $this->patch(route('admin.utilisateurs.statut', $otherAdmin))
            ->assertSessionHas('status', 'Le compte utilisateur a été désactivé.');

        $this->actingAs($otherAdmin->refresh())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_only_admins_can_access_user_management(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($responsable)
            ->get(route('admin.utilisateurs.index'))
            ->assertForbidden();
    }

    public function test_user_creation_validates_role_specific_fields_and_unique_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existing = User::factory()->create(['email' => 'existing@example.com']);

        $this->actingAs($admin)
            ->post(route('admin.utilisateurs.store'), [
                'nom' => 'Doe',
                'prenom' => 'Jane',
                'email' => $existing->email,
                'role' => 'etudiant',
                'matricule' => '12345678',
            ])
            ->assertSessionHasErrors(['email', 'filiere_id']);
    }

    public function test_admin_can_change_an_account_role_and_set_a_staff_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $student = User::factory()->create([
            'role' => 'etudiant',
            'matricule' => '12345678',
            'filiere_id' => $filiere->id,
            'password' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.utilisateurs.edit', $student))
            ->assertOk()
            ->assertSeeText('Modifier un compte utilisateur')
            ->assertSee('value="etudiant" selected', false);

        $this->put(route('admin.utilisateurs.update', $student), [
            'nom' => $student->nom,
            'prenom' => $student->prenom,
            'email' => $student->email,
            'role' => 'responsable',
            'password' => 'Responsable123',
            'password_confirmation' => 'Responsable123',
        ])->assertRedirect(route('admin.utilisateurs.index'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => 'responsable',
            'matricule' => null,
            'filiere_id' => null,
        ]);
        $this->assertTrue(Hash::check('Responsable123', $student->fresh()->password));
    }

    public function test_admin_cannot_promote_a_passwordless_student_without_setting_a_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'etudiant',
            'matricule' => '12345678',
            'password' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.utilisateurs.update', $student), [
                'nom' => $student->nom,
                'prenom' => $student->prenom,
                'email' => $student->email,
                'role' => 'responsable',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame('etudiant', $student->fresh()->role);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.utilisateurs.update', $admin), [
                'nom' => $admin->nom,
                'prenom' => $admin->prenom,
                'email' => $admin->email,
                'role' => 'responsable',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }
}

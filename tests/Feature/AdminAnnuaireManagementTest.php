<?php

namespace Tests\Feature;

use App\Models\EtudiantEneam;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnnuaireManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_search_and_remove_an_annuaire_entry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);

        $this->actingAs($admin)
            ->get(route('admin.annuaire.index'))
            ->assertOk()
            ->assertSeeText('Annuaire des étudiants ENEAM')
            ->assertSee(route('admin.annuaire.create'));

        $this->post(route('admin.annuaire.store'), [
            'matricule' => '12345678',
            'email' => 'jane@example.com',
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'filiere_id' => $filiere->id,
        ])->assertRedirect(route('admin.annuaire.index'));

        $etudiant = EtudiantEneam::where('matricule', '12345678')->firstOrFail();
        $this->get(route('admin.annuaire.index', ['q' => '12345678']))
            ->assertOk()
            ->assertSeeText('Jane Doe')
            ->assertSeeText('Inscription ouverte');

        $this->put(route('admin.annuaire.update', $etudiant), [
            'matricule' => $etudiant->matricule,
            'email' => 'jane.doe@example.com',
            'nom' => 'Doe',
            'prenom' => 'Janet',
            'filiere_id' => $filiere->id,
        ])->assertRedirect(route('admin.annuaire.index'));

        $this->assertDatabaseHas('etudiants_eneam', [
            'id' => $etudiant->id,
            'prenom' => 'Janet',
            'email' => 'jane.doe@example.com',
        ]);

        $this->delete(route('admin.annuaire.destroy', $etudiant->fresh()))
            ->assertRedirect(route('admin.annuaire.index'));

        $this->assertDatabaseMissing('etudiants_eneam', ['id' => $etudiant->id]);
    }

    public function test_registered_student_entry_cannot_be_removed_or_have_its_matricule_changed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'etudiant',
            'matricule' => '12345678',
            'email' => 'jane@example.com',
        ]);
        $entry = EtudiantEneam::create([
            'matricule' => $student->matricule,
            'email' => $student->email,
            'nom' => $student->nom,
            'prenom' => $student->prenom,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.annuaire.index'))
            ->assertOk()
            ->assertSeeText('Compte créé')
            ->assertDontSee('name="_method" value="DELETE"', false)
            ->assertDontSee('aria-label="Supprimer', false);

        $this->put(route('admin.annuaire.update', $entry), [
            'matricule' => '87654321',
            'email' => 'jane@example.com',
            'nom' => $student->nom,
            'prenom' => $student->prenom,
        ])->assertSessionHasErrors('matricule');

        $this->delete(route('admin.annuaire.destroy', $entry))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('etudiants_eneam', [
            'id' => $entry->id,
            'matricule' => '12345678',
        ]);
    }

    public function test_only_admins_can_manage_the_annuaire(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($responsable)
            ->get(route('admin.annuaire.index'))
            ->assertForbidden();
    }

    public function test_annuaire_rejects_duplicate_directory_and_account_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'role' => 'etudiant',
            'matricule' => '12345678',
            'email' => 'existing@example.com',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.annuaire.store'), [
                'matricule' => '12345678',
                'email' => 'existing@example.com',
                'nom' => 'Doe',
                'prenom' => 'Jane',
            ])
            ->assertSessionHasErrors(['matricule', 'email']);
    }
}

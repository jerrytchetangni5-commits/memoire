<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_only_exposes_administration_tools(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('image/eneamlogo.jpg')
            ->assertSeeText('Déconnexion')
            ->assertSeeText('Administration de la plateforme')
            ->assertSee(route('admin.embargo.edit'))
            ->assertSee(route('admin.annuaire.index'))
            ->assertSee(route('admin.filieres.index'))
            ->assertSee(route('admin.annees-academiques.index'))
            ->assertSee(route('admin.utilisateurs.index'))
            ->assertDontSee(route('responsable.validations.index'))
            ->assertDontSeeText('Mémoires par filière')
            ->assertDontSeeText('À traiter')
            ->assertDontSeeText('Comptes actifs')
            ->assertViewHas('comptesActifs', 1)
            ->assertViewMissing('stats')
            ->assertViewMissing('chartData');

        $this->get('/admin/memoires/deposer')->assertNotFound();
        $this->get(route('responsable.validations.index'))->assertForbidden();
        $this->getJson('/api/validation/memoires')->assertForbidden();
        $this->getJson('/api/memoires')->assertForbidden();
    }

    public function test_responsable_dashboard_shows_validation_stats_and_hides_admin_tools(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);
        $admin = User::factory()->create(['role' => 'admin']);
        $informatique = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        $gestion = Filiere::create(['code' => 'GEST', 'nom' => 'Gestion']);
        $student = User::factory()->create([
            'role' => 'etudiant',
            'filiere_id' => $informatique->id,
        ]);
        $annee = AnneeAcademique::create(['libelle' => '2025-2026']);

        $this->createMemoire($student, $informatique, $annee, 'soumis');
        $this->createMemoire($student, $informatique, $annee, 'valide');
        $this->createMemoire($student, $gestion, $annee, 'en_verification');
        $this->createMemoire($student, $gestion, $annee, 'rejete');

        $this->actingAs($responsable)
            ->get(route('responsable.dashboard'))
            ->assertOk()
            ->assertSee('image/eneamlogo.jpg')
            ->assertSeeText('Mémoires déposés')
            ->assertSeeText('Mémoires par filière')
            ->assertSeeText('Déposer un mémoire')
            ->assertSee(route('responsable.validations.index'))
            ->assertSee(route('responsable.depots.index'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats === [
                'total' => 4,
                'a_traiter' => 2,
                'valides' => 1,
                'rejetes' => 1,
            ])
            ->assertViewHas('chartData', fn (array $chartData): bool => $chartData === [
                'labels' => ['Gestion', 'Informatique'],
                'values' => [2, 2],
            ])
            ->assertDontSeeText('Filières')
            ->assertDontSee(route('admin.filieres.index'))
            ->assertDontSee(route('admin.annees-academiques.index'))
            ->assertDontSee(route('admin.embargo.edit'))
            ->assertDontSee(route('admin.utilisateurs.index'));

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_responsable_dashboard_handles_an_empty_catalogue(): void
    {
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($responsable)
            ->get(route('responsable.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats === [
                'total' => 0,
                'a_traiter' => 0,
                'valides' => 0,
                'rejetes' => 0,
            ])
            ->assertViewHas('chartData', fn (array $chartData): bool => $chartData === [
                'labels' => [],
                'values' => [],
            ])
            ->assertSeeText('La répartition apparaîtra lorsque des filières et des mémoires seront enregistrés.');
    }

    public function test_root_redirects_staff_to_their_own_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $responsable = User::factory()->create(['role' => 'responsable']);

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($responsable)->get('/')->assertRedirect(route('responsable.dashboard'));
    }

    private function createMemoire(
        User $student,
        Filiere $filiere,
        AnneeAcademique $annee,
        string $statut,
    ): void {
        Memoire::create([
            'titre' => 'Mémoire '.$statut,
            'resume' => 'Résumé de test',
            'user_id' => $student->id,
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => $statut,
        ]);
    }
}

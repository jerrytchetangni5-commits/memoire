<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Le dépôt commence par le PDF : les champs doivent pouvoir être pré-remplis
 * à partir de la page de garde (panneau « Remplissage automatique »).
 */
class DepotRemplissageAutomatiqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_deposit_form_starts_with_the_pdf_and_the_autofill_panel(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        AnneeAcademique::create(['libelle' => '2025-2026']);

        $etudiant = User::factory()->create([
            'nom' => 'Tchetangni',
            'prenom' => 'Jerry',
            'role' => 'etudiant',
            'matricule' => '11408325',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);

        $html = $this->actingAs($etudiant)->get(route('etudiant.depots.create'))->assertOk()->getContent();

        $this->assertStringContainsString('data-extraction', $html);
        $this->assertStringContainsString('Remplissage automatique', $html);
        $this->assertStringContainsString('name="fichier"', $html);

        // L'identité du déposant sert à ne pas se compter soi-même comme co-auteur
        $this->assertStringContainsString('data-extraction-utilisateur="Jerry Tchetangni"', $html);

        // Le fichier est demandé AVANT les champs texte : c'est lui qui les remplit
        $this->assertLessThan(
            mb_strpos($html, 'name="titre"'),
            mb_strpos($html, 'name="fichier"'),
            'Le champ fichier doit précéder le titre dans le formulaire.'
        );
    }

    public function test_responsable_deposit_form_uses_the_autofill_panel(): void
    {
        $filiere = Filiere::create(['code' => 'INFO', 'nom' => 'Informatique']);
        AnneeAcademique::create(['libelle' => '2025-2026']);

        $responsable = User::factory()->create([
            'nom' => 'Comlan',
            'prenom' => 'Maurice',
            'role' => 'responsable',
            'filiere_id' => $filiere->id,
            'actif' => true,
        ]);

        $html = $this->actingAs($responsable)->get(route('responsable.depots.create'))->assertOk()->getContent();

        $this->assertStringContainsString('data-extraction', $html);
        $this->assertStringContainsString('data-extraction-utilisateur="Maurice Comlan"', $html);
        $this->assertStringContainsString('name="fichier"', $html);
    }
}

<?php

namespace Tests\Feature;

use App\Models\EtudiantEneam;
use App\Models\Filiere;
use Database\Seeders\EtudiantsEneamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtudiantsEneamSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_specified_students_are_seeded_with_their_email_and_ig_filiere(): void
    {
        $this->seed(EtudiantsEneamSeeder::class);

        $filiereIg = Filiere::where('code', 'IG')->firstOrFail();

        $this->assertDatabaseHas('etudiants_eneam', [
            'matricule' => '11408325',
            'email' => 'jerrytchetangni5@gmail.com',
            'filiere_id' => $filiereIg->id,
        ]);
        $this->assertDatabaseHas('etudiants_eneam', [
            'matricule' => '13557524',
            'email' => 'maribelleakpamoli@gmail.com',
            'filiere_id' => $filiereIg->id,
        ]);
    }
}

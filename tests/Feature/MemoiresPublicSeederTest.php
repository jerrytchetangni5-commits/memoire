<?php

namespace Tests\Feature;

use App\Models\Memoire;
use Database\Seeders\MemoiresPublicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemoiresPublicSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_the_pdf_corpus_into_private_storage_idempotently(): void
    {
        Storage::fake('local');

        $this->seed(MemoiresPublicSeeder::class);
        $this->seed(MemoiresPublicSeeder::class);

        $this->assertSame(19, Memoire::query()->count());
        $this->assertSame(
            19,
            Memoire::query()->where('statut', 'valide')->whereNull('user_id')->count()
        );
        $this->assertDatabaseHas('memoires', [
            'titre' => 'Analyse prédictive du temps d’attente des navires en rade',
            'statut' => 'valide',
        ]);
        $this->assertDatabaseHas('memoires', [
            'titre' => 'SuiviConform-1 (document numérisé)',
            'auteur_nom' => null,
        ]);

        foreach (Memoire::query()->pluck('fichier') as $fichier) {
            $this->assertStringStartsWith('memoires/importes/', $fichier);
            Storage::disk('local')->assertExists($fichier);
        }
    }
}

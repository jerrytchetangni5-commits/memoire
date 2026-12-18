<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Page de garde : une image JPEG est publiée à la place du PDF.
 * Le PDF lui-même n'est jamais servi par cette route.
 */
class CouvertureMemoireTest extends TestCase
{
    use RefreshDatabase;

    private array $fichiers = [];

    protected function tearDown(): void
    {
        foreach ($this->fichiers as $chemin) {
            File::delete($chemin);
        }

        $this->fichiers = [];

        parent::tearDown();
    }

    public function test_the_cover_of_a_published_memoire_is_served_as_a_jpeg(): void
    {
        $memoire = $this->memoire('valide', avecCouverture: true);

        $this->get(route('public.couvertures.show', $memoire))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_the_cover_of_an_unpublished_memoire_is_not_public(): void
    {
        $memoire = $this->memoire('soumis', avecCouverture: true);

        $this->get(route('public.couvertures.show', $memoire))->assertNotFound();
    }

    public function test_a_memoire_without_generated_cover_returns_not_found(): void
    {
        $memoire = $this->memoire('valide', avecCouverture: false);

        $this->get(route('public.couvertures.show', $memoire))->assertNotFound();
    }

    public function test_the_catalogue_displays_the_cover_image(): void
    {
        $memoire = $this->memoire('valide', avecCouverture: true);

        $this->get(route('public.catalogue.index'))
            ->assertOk()
            ->assertSee(route('public.couvertures.show', $memoire), false)
            ->assertSee('Page de garde du mémoire : '.$memoire->titre, false);

        $this->get(route('public.catalogue.show', $memoire))
            ->assertOk()
            ->assertSee(route('public.couvertures.show', $memoire), false);
    }

    private function memoire(string $statut, bool $avecCouverture): Memoire
    {
        $filiere = Filiere::firstOrCreate(['code' => 'INFO'], ['nom' => 'Informatique']);
        $annee = AnneeAcademique::firstOrCreate(['libelle' => '2025-2026']);

        $memoire = Memoire::create([
            'titre' => 'Mémoire de test pour la couverture',
            'resume' => 'Résumé de test.',
            'filiere_id' => $filiere->id,
            'annee_academique_id' => $annee->id,
            'fichier' => 'memoires/test.pdf',
            'statut' => $statut,
        ]);

        if ($avecCouverture) {
            $memoire->update(['couverture' => 'couvertures/'.$memoire->id.'.jpg']);

            $chemin = storage_path('app/private/couvertures/'.$memoire->id.'.jpg');
            File::ensureDirectoryExists(dirname($chemin));
            // JPEG minimal (SOI + EOI) : suffisant pour vérifier le transport
            File::put($chemin, "\xFF\xD8\xFF\xD9");
            $this->fichiers[] = $chemin;
        }

        return $memoire->refresh();
    }
}

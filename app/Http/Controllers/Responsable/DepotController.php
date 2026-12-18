<?php

namespace App\Http\Controllers\Responsable;

use App\Http\Controllers\Controller;
use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Services\MemoireDepotService;
use App\Services\SimilariteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepotController extends Controller
{
    public function __construct(
        private readonly MemoireDepotService $depot,
        private readonly SimilariteService $similarite,
    ) {}

    public function index(Request $request): View
    {
        $memoires = Memoire::query()
            ->where('user_id', $request->user()->id)
            ->with(['filiere', 'anneeAcademique', 'memoireSimilaire:id,titre,statut'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('responsable.depots.index', compact('memoires'));
    }

    public function create(): View
    {
        return view('responsable.depots.create', [
            'filieres' => Filiere::query()->orderBy('nom')->get(['id', 'nom']),
            'annees' => AnneeAcademique::query()->orderByDesc('libelle')->get(['id', 'libelle']),
        ]);
    }

    /** Vérification de similarité en direct (même règle que le rejet automatique). */
    public function similarite(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => ['nullable', 'string', 'max:255'],
            'resume' => ['nullable', 'string'],
            'annee_academique_id' => ['required', 'integer', 'exists:annees_academiques,id'],
        ]);

        $analyse = $this->similarite->analyser(
            (string) ($validated['titre'] ?? ''),
            (string) ($validated['resume'] ?? ''),
            (int) $validated['annee_academique_id'],
        );

        return response()->json($this->similarite->decrire($analyse));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'resume' => ['required', 'string'],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'encadreur' => ['nullable', 'string', 'max:150'],
            'autres_auteurs' => ['nullable', 'string', 'max:255'],
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'telechargement_autorise' => ['sometimes', 'boolean'],
        ], [
            'fichier.mimes' => 'Le document doit être un fichier PDF.',
            'fichier.max' => 'Le fichier PDF ne doit pas dépasser 20 Mo.',
        ]);

        $memoire = $this->depot->deposer(
            $request->user(),
            $validated,
            $request->file('fichier'),
            $request->boolean('telechargement_autorise')
        );

        if ($memoire->statut === 'rejete') {
            return redirect()->route('responsable.depots.show', $memoire)
                ->with('avertissement', 'Mémoire rejeté automatiquement : similarité excessive avec un dépôt existant.');
        }

        return redirect()->route('responsable.depots.show', $memoire)
            ->with('status', 'Mémoire déposé, en attente de vérification.');
    }

    public function show(Request $request, Memoire $memoire): View
    {
        abort_if($memoire->user_id !== $request->user()->id, 403);

        return view('responsable.depots.show', [
            'memoire' => $memoire->load(['filiere', 'anneeAcademique', 'memoireSimilaire:id,titre,statut']),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use App\Services\AccesMemoireService;
use App\Services\LectureProgressService;
use App\Services\MemoireDepotService;
use App\Services\SimilariteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepotController extends Controller
{
    public function __construct(
        private readonly MemoireDepotService $depot,
        private readonly AccesMemoireService $acces,
        private readonly LectureProgressService $progression,
        private readonly SimilariteService $similarite,
    ) {}

    // Miroir de MemoireController::index (API)
    public function index(Request $request): View
    {
        $memoires = Memoire::where('user_id', $request->user()->id)
            ->with(['filiere', 'anneeAcademique', 'memoireSimilaire:id,titre,statut'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('etudiant.depots.index', ['memoires' => $memoires]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('etudiant.depots.create', [
            // La filière est imposée par le compte (règle Rule::in du store) : on l'affiche en lecture seule
            'filiere' => $user->filiere_id ? Filiere::find($user->filiere_id) : null,
            'annees' => AnneeAcademique::orderByDesc('libelle')->get(['id', 'libelle']),
        ]);
    }

    /**
     * Vérification de similarité en direct pendant la saisie du formulaire.
     * Même règle que le rejet automatique, affichée avant l'envoi du PDF.
     */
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

    // Miroir de MemoireController::store (API)
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if(is_null($user->filiere_id), 422, "Votre compte étudiant n'est associé à aucune filière.");

        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'resume' => ['required', 'string'],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'encadreur' => ['nullable', 'string', 'max:150'],
            'autres_auteurs' => ['nullable', 'string', 'max:255'],
            'filiere_id' => ['required', 'integer', Rule::in([$user->filiere_id])],
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'], // 20 Mo
            'telechargement_autorise' => ['sometimes', 'boolean'],
        ]);

        $memoire = $this->depot->deposer(
            $user,
            $validated,
            $request->file('fichier'),
            $request->boolean('telechargement_autorise')
        );

        if ($memoire->statut === 'rejete') {
            return redirect()->route('etudiant.depots.show', $memoire)
                ->with('avertissement', 'Mémoire rejeté automatiquement : similarité excessive avec un dépôt existant.');
        }

        return redirect()->route('etudiant.depots.show', $memoire)
            ->with('status', 'Mémoire déposé, en attente de vérification.');
    }

    // Miroir de MemoireController::show (API)
    public function show(Request $request, Memoire $memoire): View
    {
        abort_if($memoire->user_id !== $request->user()->id, 403);

        $acces = $this->acces->resoudre($request, $memoire);

        return view('etudiant.depots.show', [
            'memoire' => $memoire->load(['filiere', 'anneeAcademique', 'memoireSimilaire:id,titre,statut']),
            'progression' => $this->progression->trouver($request, $memoire, $acces),
        ]);
    }
}

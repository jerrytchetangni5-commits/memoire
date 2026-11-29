<?php

namespace App\Http\Controllers;

use App\Models\Memoire;
use App\Services\MemoireDepotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemoireController extends Controller
{
    public function __construct(private readonly MemoireDepotService $depot) {}

    public function index(Request $request): JsonResponse
    {
        $memoires = Memoire::where('user_id', $request->user()->id)
            ->with(['filiere', 'anneeAcademique'])
            ->latest()
            ->paginate(15);

        return response()->json($memoires);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $isStudent = $user->role === 'etudiant';

        abort_if(
            $isStudent && is_null($user->filiere_id),
            422,
            "Votre compte étudiant n'est associé à aucune filière."
        );

        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'resume' => ['required', 'string'],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'encadreur' => ['nullable', 'string', 'max:150'],
            'autres_auteurs' => ['nullable', 'string', 'max:255'],
            'filiere_id' => $isStudent
                ? ['required', 'integer', Rule::in([$user->filiere_id])]
                : ['required', 'integer', Rule::exists('filieres', 'id')],
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'telechargement_autorise' => ['sometimes', 'boolean'],
        ]);

        $memoire = $this->depot->deposer(
            $user,
            $validated,
            $request->file('fichier'),
            $request->boolean('telechargement_autorise')
        );

        return response()->json([
            'message' => $memoire->statut === 'rejete'
                ? 'Mémoire rejeté automatiquement : similarité excessive avec un dépôt existant.'
                : 'Mémoire déposé, en attente de vérification.',
            'memoire' => $memoire,
        ], 201);
    }

    public function show(Request $request, Memoire $memoire): JsonResponse
    {
        abort_if($memoire->user_id !== $request->user()->id, 403);

        return response()->json($memoire->load(['filiere', 'anneeAcademique']));
    }
}

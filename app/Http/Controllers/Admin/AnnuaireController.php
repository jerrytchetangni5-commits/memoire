<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EtudiantEneam;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnuaireController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $etudiants = EtudiantEneam::query()
            ->with('filiere:id,nom')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('matricule', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%");
                });
            })
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate(15)
            ->withQueryString();

        $matriculesInscrits = User::query()
            ->whereIn('matricule', $etudiants->pluck('matricule'))
            ->pluck('matricule')
            ->all();

        return view('admin.annuaire.index', compact('etudiants', 'matriculesInscrits', 'search'));
    }

    public function create(): View
    {
        return view('admin.annuaire.create', [
            'filieres' => Filiere::query()->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEntry($request);
        EtudiantEneam::create($validated);

        return redirect()->route('admin.annuaire.index')
            ->with('status', 'L’étudiant a été ajouté à l’annuaire ENEAM.');
    }

    public function edit(EtudiantEneam $etudiantEneam): View
    {
        return view('admin.annuaire.edit', [
            'etudiant' => $etudiantEneam->load('filiere'),
            'filieres' => Filiere::query()->orderBy('nom')->get(['id', 'nom']),
            'compteCree' => User::query()->where('matricule', $etudiantEneam->matricule)->exists(),
        ]);
    }

    public function update(Request $request, EtudiantEneam $etudiantEneam): RedirectResponse
    {
        $compte = User::query()->where('matricule', $etudiantEneam->matricule)->first();
        $validated = $this->validateEntry($request, $etudiantEneam, $compte);

        if ($compte && $validated['matricule'] !== $etudiantEneam->matricule) {
            return back()->withErrors([
                'matricule' => 'Le matricule ne peut pas être modifié après la création du compte étudiant.',
            ])->withInput();
        }

        $etudiantEneam->update($validated);

        return redirect()->route('admin.annuaire.index')
            ->with('status', 'L’entrée de l’annuaire ENEAM a été modifiée.');
    }

    public function destroy(EtudiantEneam $etudiantEneam): RedirectResponse
    {
        if (User::query()->where('matricule', $etudiantEneam->matricule)->exists()) {
            return redirect()->route('admin.annuaire.index')
                ->withErrors(['delete' => 'Cette entrée est liée à un compte étudiant et ne peut pas être supprimée.']);
        }

        $etudiantEneam->delete();

        return redirect()->route('admin.annuaire.index')
            ->with('status', 'L’entrée a été retirée de l’annuaire ENEAM.');
    }

    private function validateEntry(
        Request $request,
        ?EtudiantEneam $etudiant = null,
        ?User $compte = null,
    ): array {
        $matriculeUnique = Rule::unique('etudiants_eneam', 'matricule')->ignore($etudiant);
        $emailUnique = Rule::unique('etudiants_eneam', 'email')->ignore($etudiant);
        $matriculeUserUnique = Rule::unique('users', 'matricule');
        $emailUserUnique = Rule::unique('users', 'email');

        if ($compte) {
            $matriculeUserUnique->ignore($compte);
            $emailUserUnique->ignore($compte);
        }

        return $request->validate([
            'matricule' => ['required', 'digits:8', $matriculeUnique, $matriculeUserUnique],
            'email' => ['required', 'email', 'max:150', $emailUnique, $emailUserUnique],
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'filiere_id' => ['nullable', 'integer', 'exists:filieres,id'],
        ], [
            'matricule.digits' => 'Le matricule doit contenir exactement 8 chiffres.',
            'filiere_id.exists' => 'La filière sélectionnée n’existe plus.',
        ]);
    }
}

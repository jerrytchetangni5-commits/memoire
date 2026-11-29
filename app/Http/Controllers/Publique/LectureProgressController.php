<?php

namespace App\Http\Controllers\Publique;

use App\Http\Controllers\Controller;
use App\Models\Memoire;
use App\Services\AccesMemoireService;
use App\Services\LectureProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LectureProgressController extends Controller
{
    public function __construct(
        private readonly AccesMemoireService $acces,
        private readonly LectureProgressService $progression,
    ) {}

    public function store(Request $request, Memoire $memoire): JsonResponse
    {
        $acces = $this->acces->resoudre($request, $memoire);
        abort_unless($acces, 404);

        $validated = $request->validate([
            'page_number' => ['required', 'integer', 'min:1', 'max:100000'],
            'position_x' => ['required', 'numeric', 'min:0', 'max:100000'],
            'position_y' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        $this->progression->enregistrer(
            $request,
            $memoire,
            $acces,
            (int) $validated['page_number'],
            (float) $validated['position_x'],
            (float) $validated['position_y'],
        );

        return response()->json(['message' => 'Progression enregistrée.']);
    }
}

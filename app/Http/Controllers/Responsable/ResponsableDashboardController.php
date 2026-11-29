<?php

namespace App\Http\Controllers\Responsable;

use App\Http\Controllers\Controller;
use App\Models\Filiere;
use App\Models\Memoire;
use Illuminate\Contracts\View\View;

class ResponsableDashboardController extends Controller
{
    public function __invoke(): View
    {
        $memoireCounts = Memoire::query()
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->map(static fn ($count): int => (int) $count);

        $filieres = Filiere::query()
            ->withCount('memoires')
            ->orderBy('nom')
            ->get(['id', 'nom']);

        return view('responsable.dashboard', [
            'stats' => [
                'total' => array_sum($memoireCounts->all()),
                'a_traiter' => $memoireCounts->get('soumis', 0) + $memoireCounts->get('en_verification', 0),
                'valides' => $memoireCounts->get('valide', 0),
                'rejetes' => $memoireCounts->get('rejete', 0),
            ],
            'chartData' => [
                'labels' => $filieres->pluck('nom')->all(),
                'values' => $filieres->pluck('memoires_count')
                    ->map(static fn ($count): int => (int) $count)
                    ->all(),
            ],
        ]);
    }
}

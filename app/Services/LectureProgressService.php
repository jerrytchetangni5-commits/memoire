<?php

namespace App\Services;

use App\Models\LectureProgress;
use App\Models\Memoire;
use Illuminate\Http\Request;
use LogicException;

class LectureProgressService
{
    public function trouver(Request $request, Memoire $memoire, ?AccesMemoire $acces): ?LectureProgress
    {
        if (! $acces) {
            return null;
        }

        if ($request->user()) {
            return LectureProgress::where('memoire_id', $memoire->id)
                ->where('user_id', $request->user()->id)
                ->first();
        }

        if ($acces->paiement) {
            return LectureProgress::where('memoire_id', $memoire->id)
                ->where('paiement_id', $acces->paiement->id)
                ->first();
        }

        return null;
    }

    public function enregistrer(
        Request $request,
        Memoire $memoire,
        AccesMemoire $acces,
        int $pageNumber,
        float $positionX,
        float $positionY,
    ): LectureProgress {
        if ($request->user()) {
            $identity = ['user_id' => $request->user()->id, 'paiement_id' => null];
        } elseif ($acces->paiement) {
            $identity = ['user_id' => null, 'paiement_id' => $acces->paiement->id];
        } else {
            throw new LogicException('A reader must have a user account or a verified payment.');
        }

        return LectureProgress::updateOrCreate(
            ['memoire_id' => $memoire->id, ...$identity],
            [
                'page_number' => $pageNumber,
                'position_x' => $positionX,
                'position_y' => $positionY,
            ],
        );
    }
}

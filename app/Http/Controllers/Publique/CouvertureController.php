<?php

namespace App\Http\Controllers\Publique;

use App\Http\Controllers\Controller;
use App\Models\Memoire;
use App\Services\AccesMemoireService;
use App\Services\CouvertureService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sert la page de garde (JPEG) sans jamais exposer le PDF.
 *
 * Visible pour un mémoire publié (catalogue public), et pour le déposant ou
 * le personnel sur un mémoire non publié (suivi de dépôt, validation).
 */
class CouvertureController extends Controller
{
    public function __invoke(Request $request, Memoire $memoire, AccesMemoireService $acces, CouvertureService $couvertures): BinaryFileResponse
    {
        $user = $request->user();

        $autorise = $acces->estPublic($memoire)
            || ($user !== null && ($memoire->user_id === $user->id || in_array($user->role, ['responsable', 'admin'], true)));

        abort_unless($autorise, 404);
        abort_unless($couvertures->existe($memoire), 404);

        $reponse = response()->file($couvertures->cheminAbsolu($memoire), [
            'Content-Type' => 'image/jpeg',
            // Une page de garde publiée ne change plus : cache long côté navigateur
            'Cache-Control' => $acces->estPublic($memoire)
                ? 'public, max-age=604800'
                : 'private, max-age=600',
        ]);

        return $reponse;
    }
}

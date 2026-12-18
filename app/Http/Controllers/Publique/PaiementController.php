<?php

namespace App\Http\Controllers\Publique;

use App\Http\Controllers\Controller;
use App\Models\Memoire;
use App\Models\Paiement;
use App\Services\AccesMemoireService;
use App\Services\FedaPayService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaiementController extends Controller
{
    public function __construct(
        private readonly AccesMemoireService $acces,
        private readonly FedaPayService $fedapay,
    ) {}

    /**
     * Crée une transaction dont le montant et le mémoire sont fixés côté serveur.
     */
    public function initialiser(Memoire $memoire): JsonResponse
    {
        abort_unless($this->acces->estPublic($memoire), 404);

        try {
            // Le montant, la devise et la description sont renvoyés au widget :
            // ils viennent du serveur, jamais du navigateur.
            return response()->json([
                'transaction_id' => $this->fedapay->creerTransaction($memoire),
                'montant' => $this->fedapay->montant(),
                'devise' => $this->fedapay->devise(),
                'description' => $this->fedapay->description($memoire),
            ]);
        } catch (RuntimeException $e) {
            report($e);

            return response()->json([
                'message' => 'Le paiement ne peut pas être préparé pour le moment. Réessayez dans quelques instants.',
            ], 503);
        }
    }

    /**
     * Vérifie la transaction auprès de FedaPay avant de délivrer un jeton d'accès.
     */
    public function store(Request $request, Memoire $memoire): RedirectResponse
    {
        abort_unless($this->acces->estPublic($memoire), 404);

        $validated = $request->validate([
            'transaction_id' => ['required', 'string', 'max:100', 'regex:/^\d+$/'],
        ], [
            'transaction_id.required' => 'Saisissez le numéro du reçu FedaPay.',
            'transaction_id.regex' => 'Le numéro du reçu FedaPay doit contenir uniquement des chiffres.',
        ]);

        return $this->tenterAcces($request, $memoire, $validated['transaction_id']);
    }

    /**
     * Page de paiement hébergée par FedaPay, pour une transaction créée par nous.
     *
     * Voie de secours quand le widget ne s'ouvre pas (l'hôte du widget et celui de
     * la page hébergée sont deux services distincts chez FedaPay).
     */
    public function lien(Request $request, Memoire $memoire): RedirectResponse
    {
        abort_unless($this->acces->estPublic($memoire), 404);

        try {
            $transactionId = $this->fedapay->creerTransaction($memoire);
            $url = $this->fedapay->lienPaiement($transactionId);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors([
                'transaction_id' => 'Le paiement ne peut pas être préparé pour le moment. Réessayez dans quelques instants.',
            ]);
        }

        // On garde la transaction sous la main : au retour, la vérification est automatique
        $request->session()->put('paiement_en_cours', [
            'memoire_id' => $memoire->id,
            'transaction_id' => $transactionId,
        ]);

        return redirect()->away($url);
    }

    /**
     * Retour de la page de paiement hébergée : on vérifie la transaction mémorisée
     * en session, sans faire ressaisir de numéro de reçu.
     */
    public function verifierEnCours(Request $request, Memoire $memoire): RedirectResponse
    {
        abort_unless($this->acces->estPublic($memoire), 404);

        $enCours = $request->session()->get('paiement_en_cours');

        if (! is_array($enCours) || (int) ($enCours['memoire_id'] ?? 0) !== $memoire->id) {
            return $this->refus('Aucun paiement en cours pour ce mémoire. Utilisez « J’ai déjà payé » avec votre numéro de reçu.');
        }

        return $this->tenterAcces($request, $memoire, (string) $enCours['transaction_id']);
    }

    /** Vérifie une transaction auprès de FedaPay et délivre l'accès si elle est valide. */
    private function tenterAcces(Request $request, Memoire $memoire, string $transactionId): RedirectResponse
    {
        $prix = (int) config('memoires.prix_acces');

        // Une transaction ne sert qu'une fois, pour un seul mémoire
        $existant = Paiement::where('prestataire', 'fedapay')
            ->where('transaction_id', $transactionId)
            ->first();
        if ($existant && $existant->statut === Paiement::REUSSI) {
            return $this->refus('Cette transaction a déjà été utilisée. Saisissez votre code d’accès pour ouvrir le mémoire.');
        }

        try {
            $resultat = $this->fedapay->verifierTransaction($transactionId);
        } catch (RuntimeException $e) {
            report($e);

            return $this->refus('Le paiement n’a pas pu être confirmé pour le moment. Réessayez dans quelques instants.');
        }

        if ($resultat['transaction_id'] !== $transactionId) {
            return $this->refus('La confirmation du paiement ne correspond pas à la transaction envoyée.');
        }

        if ($resultat['memoire_id'] !== (string) $memoire->id || $resultat['devise'] !== config('services.fedapay.currency')) {
            return $this->refus('Cette transaction n’a pas été créée pour ce mémoire ou dans la devise attendue.');
        }

        $succes = in_array($resultat['statut'], ['approved', 'transferred'], true);

        if ($succes && $resultat['montant'] >= $prix) {
            $request->session()->forget('paiement_en_cours');

            return $this->delivrerAcces($request, $memoire, $transactionId, $resultat['montant']);
        }

        if (in_array($resultat['statut'], ['declined', 'canceled', 'failed'], true) || $succes) {
            // Échec, ou paiement réussi mais montant insuffisant : on garde la trace, sans donner accès
            $this->enregistrerEchec($memoire, $transactionId, $resultat['montant']);

            return $this->refus($succes
                ? "Le montant payé est inférieur au prix du mémoire ({$prix} ".config('memoires.devise').'). Contactez la bibliothèque en indiquant la référence '.$transactionId.'.'
                : 'Le paiement n’a pas abouti. Vous pouvez réessayer.');
        }

        // PENDING, TRANSACTION_NOT_FOUND, statut inconnu… : aucun accès, aucune trace d'échec définitive
        return $this->refus('FedaPay ne confirme pas ce paiement. S’il vient d’être effectué, patientez quelques minutes puis saisissez sa référence ci-dessous.');
    }

    // Saisie d'un code d'accès déjà obtenu (autre appareil, session expirée…)
    public function acces(Request $request, Memoire $memoire): RedirectResponse
    {
        abort_unless($this->acces->estPublic($memoire), 404);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        if (! $this->acces->trouver($memoire, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => ['Code d’accès invalide pour ce mémoire.'],
            ]);
        }

        $this->acces->retenir($request, $memoire, $validated['code']);

        return redirect()->route('public.catalogue.show', $memoire)
            ->with('status', 'Accès ouvert : vous pouvez lire ce mémoire.');
    }

    /**
     * Paiement de démonstration (local uniquement) : même parcours qu'un vrai
     * paiement, sans appeler FedaPay. Sert à tester le code d'accès, la lecture,
     * le filigrane et le téléchargement quand la page FedaPay est injoignable.
     */
    public function simuler(Request $request, Memoire $memoire): RedirectResponse
    {
        abort_unless($this->fedapay->demoActive(), 404);
        abort_unless($this->acces->estPublic($memoire), 404);

        $reference = 'DEMO-'.now()->format('YmdHis').'-'.random_int(1000, 9999);

        Log::warning('Paiement de démonstration utilisé (aucun encaissement réel).', [
            'memoire_id' => $memoire->id,
            'reference' => $reference,
        ]);

        return $this->delivrerAcces(
            $request,
            $memoire,
            $reference,
            $this->fedapay->montant(),
            'demo',
        );
    }

    private function delivrerAcces(
        Request $request,
        Memoire $memoire,
        string $transactionId,
        int $montant,
        string $prestataire = 'fedapay',
    ): RedirectResponse {
        try {
            $jeton = DB::transaction(function () use ($memoire, $transactionId, $montant, $prestataire) {
                $paiement = Paiement::where('prestataire', $prestataire)
                    ->where('transaction_id', $transactionId)
                    ->lockForUpdate()
                    ->first();

                if ($paiement && $paiement->statut === Paiement::REUSSI) {
                    return null; // une requête concurrente a déjà délivré le jeton
                }

                $jeton = $this->acces->genererJeton();

                $paiement ??= new Paiement([
                    'prestataire' => $prestataire,
                    'transaction_id' => $transactionId,
                ]);
                $paiement->fill([
                    'memoire_id' => $memoire->id,
                    'montant' => $montant,
                    'statut' => Paiement::REUSSI,
                    'jeton_hash' => $this->acces->hacher($jeton),
                ])->save();

                return $jeton;
            });
        } catch (UniqueConstraintViolationException) {
            $jeton = null;
        }

        if ($jeton === null) {
            return $this->refus('Cette transaction a déjà été utilisée. Saisissez votre code d’accès pour ouvrir le mémoire.');
        }

        $this->acces->retenir($request, $memoire, $jeton);

        // Le jeton en clair n'est affiché qu'une fois (flash) : seul son hash est conservé
        return redirect()->route('public.catalogue.show', $memoire)
            ->with('jeton_acces', $jeton)
            ->with('status', 'Paiement confirmé : le mémoire est ouvert.');
    }

    private function enregistrerEchec(Memoire $memoire, string $transactionId, int $montant): void
    {
        try {
            Paiement::firstOrCreate(
                ['prestataire' => 'fedapay', 'transaction_id' => $transactionId],
                ['memoire_id' => $memoire->id, 'montant' => $montant, 'statut' => Paiement::ECHOUE, 'jeton_hash' => null],
            );
        } catch (UniqueConstraintViolationException) {
            // déjà enregistrée par une requête concurrente
        }
    }

    private function refus(string $message): RedirectResponse
    {
        return back()->withInput()->withErrors(['transaction_id' => $message]);
    }
}

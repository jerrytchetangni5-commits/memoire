<?php

namespace App\Services;

use App\Models\ApplicationSetting;
use App\Models\Memoire;
use App\Models\User;
use App\Notifications\MemoireRejeteNotification;
use App\Notifications\MemoireValideNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemoireValidationService
{
    public function authorizeQueue(User $actor): void
    {
        abort_unless($actor->role === 'responsable', 403, 'Seul le responsable de la bibliothèque peut valider les mémoires.');
    }

    public function authorizeMemoire(User $actor, Memoire $memoire): void
    {
        $this->authorizeQueue($actor);
    }

    public function marquerEnVerification(User $actor, Memoire $memoire): Memoire
    {
        $this->authorizeMemoire($actor, $memoire);

        return DB::transaction(function () use ($memoire): Memoire {
            $memoire = Memoire::query()->lockForUpdate()->findOrFail($memoire->id);

            if ($memoire->statut !== 'soumis') {
                throw ValidationException::withMessages([
                    'statut' => "Ce mémoire n'est plus en attente de vérification.",
                ]);
            }

            $memoire->update(['statut' => 'en_verification']);

            return $memoire;
        });
    }

    public function valider(User $actor, Memoire $memoire): Memoire
    {
        $memoire = $this->decider($actor, $memoire, 'valide');

        if ($memoire->etudiant) {
            $memoire->etudiant->notify(new MemoireValideNotification($memoire));
        }

        // Le catalogue affiche la page de garde : on la génère si elle manque encore
        if (! $memoire->couverture) {
            app(CouvertureService::class)->generer($memoire);
        }

        return $memoire;
    }

    public function rejeter(User $actor, Memoire $memoire, string $motif): Memoire
    {
        $memoire = $this->decider($actor, $memoire, 'rejete', $motif);

        if ($memoire->etudiant) {
            $memoire->etudiant->notify(new MemoireRejeteNotification($memoire));
        }

        return $memoire;
    }

    private function decider(User $actor, Memoire $memoire, string $statut, ?string $motif = null): Memoire
    {
        $this->authorizeMemoire($actor, $memoire);

        return DB::transaction(function () use ($actor, $memoire, $statut, $motif): Memoire {
            $memoire = Memoire::query()->lockForUpdate()->findOrFail($memoire->id);

            if (! in_array($memoire->statut, ['soumis', 'en_verification'], true)) {
                throw ValidationException::withMessages([
                    'statut' => 'Une décision a déjà été prise pour ce mémoire.',
                ]);
            }

            $dateValidation = now();
            $dateEmbargo = null;

            if ($statut === 'valide') {
                $embargoDays = ApplicationSetting::current()->embargo_duration_days;
                $dateEmbargo = $dateValidation->copy()->addDays($embargoDays);
            }

            $memoire->update([
                'statut' => $statut,
                'motif_rejet' => $motif,
                'valide_par' => $actor->id,
                'date_validation' => $dateValidation,
                'date_embargo' => $dateEmbargo,
            ]);

            return $memoire;
        });
    }
}

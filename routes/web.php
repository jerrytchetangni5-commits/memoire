<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\AnneeAcademiqueController;
use App\Http\Controllers\Admin\AnnuaireController;
use App\Http\Controllers\Admin\EmbargoSettingsController;
use App\Http\Controllers\Admin\FiliereController;
use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\Auth\StudentLoginController;
use App\Http\Controllers\Auth\StudentRegisterController;
use App\Http\Controllers\Etudiant\DepotController;
use App\Http\Controllers\Etudiant\FavoriController;
use App\Http\Controllers\Etudiant\HistoriqueController;
use App\Http\Controllers\Etudiant\NotificationController;
use App\Http\Controllers\Publique\CatalogueController;
use App\Http\Controllers\Publique\CouvertureController;
use App\Http\Controllers\Publique\LectureController;
use App\Http\Controllers\Publique\LectureProgressController;
use App\Http\Controllers\Publique\PaiementController;
use App\Http\Controllers\Responsable\DepotController as ResponsableDepotController;
use App\Http\Controllers\Responsable\ResponsableDashboardController;
use App\Http\Controllers\Responsable\WebValidationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/connexion', [AdminLoginController::class, 'create'])->name('login');
    Route::post('/connexion', [AdminLoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::middleware('role:admin')
        ->get('/', AdminDashboardController::class)
        ->name('dashboard');

    Route::middleware('role:admin')->group(function () {
        Route::resource('annuaire', AnnuaireController::class)
            ->except('show')
            ->parameters(['annuaire' => 'etudiantEneam']);
        Route::resource('filieres', FiliereController::class)
            ->except('show')
            ->parameters(['filieres' => 'filiere']);
        Route::resource('annees-academiques', AnneeAcademiqueController::class)
            ->except('show')
            ->parameters(['annees-academiques' => 'anneeAcademique']);

        Route::get('/embargo', [EmbargoSettingsController::class, 'edit'])->name('embargo.edit');
        Route::patch('/embargo', [EmbargoSettingsController::class, 'update'])->name('embargo.update');

        Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
        Route::get('/utilisateurs/creer', [UtilisateurController::class, 'create'])->name('utilisateurs.create');
        Route::post('/utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
        Route::get('/utilisateurs/{user}/modifier', [UtilisateurController::class, 'edit'])->name('utilisateurs.edit');
        Route::put('/utilisateurs/{user}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
        Route::delete('/utilisateurs/{user}', [UtilisateurController::class, 'destroy'])
            ->name('utilisateurs.destroy');
        Route::patch('/utilisateurs/{user}/statut', [UtilisateurController::class, 'toggleStatus'])
            ->name('utilisateurs.statut');
    });

    Route::post('/deconnexion', [AdminLoginController::class, 'destroy'])
        ->middleware('auth')
        ->name('logout');
});

Route::middleware('role:responsable')
    ->prefix('responsable')
    ->name('responsable.')
    ->group(function () {
        Route::get('/', ResponsableDashboardController::class)->name('dashboard');
        Route::get('/validations', [WebValidationController::class, 'index'])->name('validations.index');
        Route::get('/validations/{memoire}', [WebValidationController::class, 'show'])->name('validations.show');
        Route::get('/validations/{memoire}/fichier', [WebValidationController::class, 'fichier'])
            ->name('validations.fichier');
        Route::patch('/validations/{memoire}/en-verification', [WebValidationController::class, 'marquerEnVerification'])
            ->name('validations.en-verification');
        Route::patch('/validations/{memoire}/valider', [WebValidationController::class, 'valider'])
            ->name('validations.valider');
        Route::patch('/validations/{memoire}/rejeter', [WebValidationController::class, 'rejeter'])
            ->name('validations.rejeter');

        Route::get('/mes-depots', [ResponsableDepotController::class, 'index'])->name('depots.index');
        Route::get('/mes-depots/nouveau', [ResponsableDepotController::class, 'create'])->name('depots.create');
        Route::post('/mes-depots/similarite', [ResponsableDepotController::class, 'similarite'])
            ->middleware('throttle:30,1')->name('depots.similarite');
        Route::post('/mes-depots', [ResponsableDepotController::class, 'store'])
            ->middleware('throttle:10,1')->name('depots.store');
        Route::get('/mes-depots/{memoire}', [ResponsableDepotController::class, 'show'])->name('depots.show');
    });

// Accueil : catalogue public ; les étudiants connectés conservent l'accès à leur ancien espace.
Route::get('/', function (Request $request) {
    $role = $request->user()?->role;

    if ($role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($role === 'responsable') {
        return redirect()->route('responsable.dashboard');
    }

    if ($role === 'etudiant') {
        return redirect()->route('etudiant.catalogue.index');
    }

    return redirect()->route('public.catalogue.index');
})->name('home');

Route::get('/espace-etudiant/catalogue', [CatalogueController::class, 'index'])
    ->name('etudiant.catalogue.index');
Route::get('/espace-etudiant/catalogue/{memoire}', [CatalogueController::class, 'show'])
    ->name('etudiant.catalogue.show');

// Pages réservées aux visiteurs non connectés
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [StudentRegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [StudentRegisterController::class, 'store'])
        ->middleware('throttle:10,1')->name('register.store');

    // Le nom "login" est obligatoire : Laravel y renvoie les visiteurs non connectés
    Route::get('/connexion', [StudentLoginController::class, 'create'])->name('login');
    Route::post('/connexion', [StudentLoginController::class, 'requestOtp'])
        ->middleware('throttle:5,1')->name('login.otp.request');

    Route::get('/connexion/code', [StudentLoginController::class, 'showOtp'])->name('login.otp');
    Route::post('/connexion/code', [StudentLoginController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')->name('login.otp.verify');
    Route::post('/connexion/code/renvoyer', [StudentLoginController::class, 'resendOtp'])
        ->middleware('throttle:3,1')->name('login.otp.resend');
});

// Pages OUVERTES À TOUS (pas de middleware "auth").
// Le catalogue et les métadonnées sont publics ; l'accès au PDF est décidé dans les contrôleurs :
//   - connecté : lecture selon la règle historique (public / propriétaire / staff) ;
//   - externe : jeton délivré après paiement FedaPay vérifié, pour la lecture uniquement ;
//   - téléchargement : réservé aux étudiants ENEAM connectés si la case du mémoire est cochée.
// Noms préfixés "public." : routes/api.php définit déjà catalogue.index, catalogue.show, etc.
Route::name('public.')->group(function () {
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/catalogue/{memoire}', [CatalogueController::class, 'show'])->name('catalogue.show');

    // Page de garde du mémoire : une image, jamais le PDF
    Route::get('/memoires/{memoire}/couverture', CouvertureController::class)
        ->name('couvertures.show');

    Route::post('/catalogue/{memoire}/paiement/transaction', [PaiementController::class, 'initialiser'])
        ->middleware('throttle:10,1')->name('paiement.transaction');
    Route::post('/catalogue/{memoire}/paiement', [PaiementController::class, 'store'])
        ->middleware('throttle:10,1')->name('paiement.store');
    Route::post('/catalogue/{memoire}/acces', [PaiementController::class, 'acces'])
        ->middleware('throttle:10,1')->name('acces.store');

    // Page de paiement hébergée par FedaPay (voie de secours si le widget ne s'ouvre pas)
    Route::get('/catalogue/{memoire}/paiement/lien', [PaiementController::class, 'lien'])
        ->middleware('throttle:10,1')->name('paiement.lien');
    Route::post('/catalogue/{memoire}/paiement/verifier', [PaiementController::class, 'verifierEnCours'])
        ->middleware('throttle:10,1')->name('paiement.verifier');

    // Paiement de démonstration : n'existe que si FEDAPAY_DEMO=true en local (404 sinon)
    Route::post('/catalogue/{memoire}/paiement/demo', [PaiementController::class, 'simuler'])
        ->middleware('throttle:10,1')->name('paiement.demo');

    Route::get('/memoires/{memoire}/lecture', [LectureController::class, 'lire'])->name('memoires.lecture');
    Route::post('/memoires/{memoire}/progression-lecture', [LectureProgressController::class, 'store'])
        ->middleware('throttle:30,1')->name('memoires.progression.store');
    Route::get('/memoires/{memoire}/telechargement', [LectureController::class, 'telecharger'])
        ->name('memoires.telechargement');
});

// Pages réservées aux utilisateurs connectés (guard "web" : session, établie par Auth::login() après le code OTP)
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [StudentLoginController::class, 'logout'])->name('logout');

    // Espace étudiant (noms préfixés "etudiant.", pour ne pas heurter ceux de routes/api.php)
    Route::middleware('role:etudiant')->name('etudiant.')->group(function () {
        // Mes dépôts : liste, formulaire, enregistrement, détail
        Route::get('/mes-depots', [DepotController::class, 'index'])->name('depots.index');
        Route::get('/mes-depots/nouveau', [DepotController::class, 'create'])->name('depots.create');
        // Vérification de similarité en direct pendant la saisie (titre + résumé)
        Route::post('/mes-depots/similarite', [DepotController::class, 'similarite'])
            ->middleware('throttle:30,1')->name('depots.similarite');
        Route::post('/mes-depots', [DepotController::class, 'store'])
            ->middleware('throttle:10,1')->name('depots.store');
        Route::get('/mes-depots/{memoire}', [DepotController::class, 'show'])->name('depots.show');

        // Favoris
        Route::get('/favoris', [FavoriController::class, 'index'])->name('favoris.index');
        Route::post('/favoris', [FavoriController::class, 'store'])->name('favoris.store');
        Route::delete('/favoris/{memoire}', [FavoriController::class, 'destroy'])->name('favoris.destroy');

        // Historique de lecture
        Route::get('/historique', [HistoriqueController::class, 'index'])->name('historique');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/lues', [NotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::patch('/notifications/{notification}/lue', [NotificationController::class, 'markAsRead'])
            ->name('notifications.read');
    });
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReleveController;
use App\Http\Middleware\EtudiantConnecte;
use Illuminate\Support\Facades\Route;

// Connexion par lien envoyé à une adresse universitaire
Route::get('/connexion', [ConnexionController::class, 'formulaire'])->name('connexion');
Route::post('/connexion', [ConnexionController::class, 'envoyer'])->middleware('throttle:5,1');
Route::get('/connexion/{jeton}', [ConnexionController::class, 'confirmer'])->name('connexion.confirmer');
Route::post('/connexion/{jeton}', [ConnexionController::class, 'valider'])->middleware('throttle:10,1')->name('connexion.valider');
Route::post('/deconnexion', [ConnexionController::class, 'deconnexion'])->name('deconnexion');

Route::middleware(EtudiantConnecte::class)->group(function () {
    Route::redirect('/', '/promotion');

    Route::get('/promotion', [PromotionController::class, 'index'])->name('promotion');

    // Le numéro d'anonymat est envoyé en POST puis gardé en session : il n'apparaît
    // ni dans l'adresse, ni dans l'historique, ni dans les journaux du serveur.
    Route::get('/releve', [ReleveController::class, 'show'])->name('releve');
    Route::post('/releve', [ReleveController::class, 'choisir'])
        ->middleware('throttle:30,1') // freine l'essai de numéros au hasard
        ->name('releve.choisir');

    // Case « me prévenir par e-mail des nouvelles notes »
    Route::post('/alertes', [AbonnementController::class, 'basculer'])->name('alertes');
});

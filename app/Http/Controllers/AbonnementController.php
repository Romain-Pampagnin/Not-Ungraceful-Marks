<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Case « me prévenir des nouvelles notes » de l'onglet Mon relevé. */
class AbonnementController extends Controller
{
    public function basculer(Request $request): RedirectResponse
    {
        $actif = $request->boolean('actif');
        $email = $request->session()->get('etudiant');

        if ($actif) {
            Abonnement::firstOrCreate(['email' => $email]);
        } else {
            Abonnement::where('email', $email)->delete(); // l'adresse n'est plus conservée
        }

        return back()->with('abonnement', $actif
            ? 'Alertes activées : vous recevrez un e-mail à chaque nouvelle note.'
            : 'Alertes désactivées : votre adresse a été effacée.');
    }
}

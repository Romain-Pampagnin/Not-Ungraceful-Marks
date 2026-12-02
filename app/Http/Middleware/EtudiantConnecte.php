<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve une page aux personnes connectées par lien e-mail. */
class EtudiantConnecte
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->session()->get('etudiant');
        $adresses = config('acces.adresses');

        // Une session ouverte avant une restriction de la liste d'adresses est fermée
        if ($email && $adresses && ! in_array($email, $adresses, true)) {
            $request->session()->invalidate();
            $email = null;
        }

        if (! $email) {
            return redirect()->guest(route('connexion'));
        }

        return $next($request);
    }
}

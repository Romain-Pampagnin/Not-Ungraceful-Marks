<?php

namespace App\Http\Controllers;

use App\Mail\LienConnexion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connexion sans mot de passe : un lien à usage unique est envoyé à une adresse
 * universitaire. Aucun compte n'est enregistré : seule la session retient l'adresse.
 */
class ConnexionController extends Controller
{
    public function formulaire(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('etudiant')) {
            return redirect()->route('promotion');
        }

        return view('connexion.formulaire', ['domaines' => config('acces.domaines')]);
    }

    public function envoyer(Request $request): RedirectResponse
    {
        $domaines = config('acces.domaines');
        $adresses = config('acces.adresses');
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $email = $request->validate([
            'email' => ['required', 'string', 'max:254', 'email:rfc', function ($attribut, $valeur, $echec) use ($domaines, $adresses) {
                if (! in_array(Str::after($valeur, '@'), $domaines, true)) {
                    $echec('Utilisez votre adresse universitaire (@'.implode(', @', $domaines).').');
                } elseif ($adresses && ! in_array($valeur, $adresses, true)) {
                    $echec("Cette adresse n'est pas autorisée à se connecter pour le moment.");
                }
            }],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => "Cette adresse e-mail n'est pas valide.",
        ])['email'];

        // Pas plus de quelques liens par adresse, pour éviter d'inonder une boîte
        $cle = 'lien-connexion:'.sha1($email);
        if (RateLimiter::tooManyAttempts($cle, config('acces.liens_par_adresse'))) {
            throw ValidationException::withMessages([
                'email' => 'Trop de liens demandés pour cette adresse. Réessayez dans '.ceil(RateLimiter::availableIn($cle) / 60).' min.',
            ]);
        }
        RateLimiter::hit($cle, 600);

        $minutes = config('acces.lien_minutes');
        $jeton = Str::random(48);
        Cache::put(self::cle($jeton), $email, now()->addMinutes($minutes));

        Mail::to($email)->send(new LienConnexion(route('connexion.confirmer', $jeton), $minutes));

        return redirect()->route('connexion')->with('envoye', $email);
    }

    /**
     * Le lien de l'e-mail mène à un bouton plutôt que de connecter directement :
     * les antivirus de messagerie ouvrent les liens et consommeraient le jeton.
     */
    public function confirmer(string $jeton): View
    {
        return view('connexion.confirmer', [
            'jeton' => $jeton,
            'valide' => Cache::has(self::cle($jeton)),
        ]);
    }

    public function valider(Request $request, string $jeton): RedirectResponse|View
    {
        $email = Cache::pull(self::cle($jeton)); // usage unique

        if (! $email) {
            return view('connexion.confirmer', ['jeton' => $jeton, 'valide' => false]);
        }

        $request->session()->regenerate();
        $request->session()->put('etudiant', $email);

        return redirect()->intended(route('promotion'));
    }

    public function deconnexion(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    }

    private static function cle(string $jeton): string
    {
        return 'connexion:'.hash('sha256', $jeton);
    }
}

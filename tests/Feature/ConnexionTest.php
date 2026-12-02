<?php

namespace Tests\Feature;

use App\Mail\LienConnexion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_pages_sont_reservees_aux_personnes_connectees(): void
    {
        $this->get('/promotion')->assertRedirect('/connexion');
        $this->get('/releve')->assertRedirect('/connexion');
        $this->post('/releve', ['anonymat' => 'A000000'])->assertRedirect('/connexion');
    }

    public function test_seules_les_adresses_universitaires_recoivent_un_lien(): void
    {
        Mail::fake();

        $this->post('/connexion', ['email' => 'quelquun@gmail.com'])->assertSessionHasErrors('email');
        $this->post('/connexion', ['email' => 'x@etu.unistra.fr.pirate.com'])->assertSessionHasErrors('email');
        Mail::assertNothingSent();

        $this->post('/connexion', ['email' => ' Prenom.Nom@ETU.unistra.fr '])->assertRedirect('/connexion');
        Mail::assertSent(LienConnexion::class, fn ($m) => $m->hasTo('prenom.nom@etu.unistra.fr'));
    }

    public function test_liste_d_adresses_autorisees(): void
    {
        Mail::fake();
        config(['acces.adresses' => ['moi@etu.unistra.fr']]);

        $this->post('/connexion', ['email' => 'autre@etu.unistra.fr'])->assertSessionHasErrors('email');
        Mail::assertNothingSent();

        $this->post('/connexion', ['email' => 'Moi@etu.unistra.fr'])->assertRedirect('/connexion');
        Mail::assertSent(LienConnexion::class);
        // Une session ouverte avec une autre adresse est fermée
        $this->withSession(['etudiant' => 'autre@etu.unistra.fr'])->get('/promotion')->assertRedirect('/connexion');
    }

    public function test_un_lien_connecte_une_seule_fois(): void
    {
        Mail::fake();
        $this->post('/connexion', ['email' => 'prenom.nom@etu.unistra.fr']);

        $url = null;
        Mail::assertSent(LienConnexion::class, function ($m) use (&$url) {
            $url = $m->url;

            return true;
        });
        $chemin = parse_url($url, PHP_URL_PATH);

        // Ouvrir le lien (comme le ferait un antivirus de messagerie) ne connecte pas
        $this->get($chemin)->assertOk()->assertSee('Me connecter');
        $this->get('/promotion')->assertRedirect('/connexion');

        $this->post($chemin)->assertRedirect('/promotion');
        $this->assertSame('prenom.nom@etu.unistra.fr', session('etudiant'));
        $this->get('/promotion')->assertOk()->assertHeader('X-Robots-Tag');

        // Deuxième usage refusé
        $this->post('/deconnexion')->assertRedirect('/connexion');
        $this->post($chemin)->assertOk()->assertSee('Lien expiré ou déjà utilisé');
        $this->get('/promotion')->assertRedirect('/connexion');
    }

    public function test_le_numero_d_anonymat_ne_passe_pas_par_l_adresse(): void
    {
        $this->withSession(['etudiant' => 'prenom.nom@etu.unistra.fr']);

        $this->post('/releve', ['anonymat' => 'a000000', 'tout' => 1])->assertRedirect('/releve?tout=1');
        $this->assertSame('A000000', session('anonymat'));
        $this->get('/releve')->assertOk()->assertSee('A000000');
    }
}

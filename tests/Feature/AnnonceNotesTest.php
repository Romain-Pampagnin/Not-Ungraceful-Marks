<?php

namespace Tests\Feature;

use App\Mail\NouvellesNotes;
use App\Models\Abonnement;
use App\Models\Element;
use App\Models\Etudiant;
use App\Models\Note;
use App\Models\Releve;
use App\Services\Annonces\AnnonceNotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AnnonceNotesTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<Releve> */
    private array $releves = [];

    private Element $matiere;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['acces.adresses' => ['moi@etu.unistra.fr', 'ami@etu.unistra.fr']]);

        // Une promo de 10 relevés en S3
        for ($i = 0; $i < 10; $i++) {
            $etudiant = Etudiant::create(['anonymat' => sprintf('A%06d', $i)]);
            $this->releves[] = Releve::create([
                'etudiant_id' => $etudiant->id, 'annee' => '2026/2027', 'semestre' => 'S3',
                'parcours' => 'A', 'fichier' => "/A{$i}.pdf",
            ]);
        }
        $this->matiere = $this->element('matiere', 'S31', 'Programmation système');
    }

    private function element(string $type, string $code, string $libelle, ?int $parent = null): Element
    {
        return Element::create([
            'annee' => '2026/2027', 'semestre' => 'S3', 'cle' => $code.'|'.$libelle,
            'type' => $type, 'code' => $code, 'libelle' => $libelle, 'parent_id' => $parent,
        ]);
    }

    /** Donne une note à l'élément dans les $n premiers relevés. */
    private function noter(Element $element, int $n): void
    {
        foreach (array_slice($this->releves, 0, $n) as $releve) {
            Note::create(['releve_id' => $releve->id, 'element_id' => $element->id, 'valeur' => 12, 'statut' => 'note']);
        }
    }

    private function verifier()
    {
        return app(AnnonceNotes::class)->verifier();
    }

    public function test_le_premier_passage_enregistre_l_existant_sans_ecrire(): void
    {
        Abonnement::create(['email' => 'moi@etu.unistra.fr']);
        $cc1 = $this->element('evaluation', 'S31', 'CC1', $this->matiere->id);
        $this->noter($cc1, 8);

        $this->assertCount(0, $this->verifier());
        Mail::assertNothingSent();
        $this->assertNotNull($cc1->fresh()->annoncee_le);
    }

    public function test_une_note_recue_par_plus_de_la_moitie_est_annoncee_une_fois_aux_abonnes_autorises(): void
    {
        $cc1 = $this->element('evaluation', 'S31', 'CC1', $this->matiere->id);
        $this->noter($cc1, 10);
        $this->verifier(); // premier passage

        Abonnement::create(['email' => 'moi@etu.unistra.fr']);
        Abonnement::create(['email' => 'parti@etu.unistra.fr']); // plus dans ACCES_ADRESSES
        $cc2 = $this->element('evaluation', 'S31', 'CC2', $this->matiere->id);

        // Exactement la moitié : pas encore publiée
        $this->noter($cc2, 5);
        $this->assertCount(0, $this->verifier());
        Mail::assertNothingSent();

        // Plus de la moitié : annoncée
        Note::create(['releve_id' => $this->releves[5]->id, 'element_id' => $cc2->id, 'valeur' => 9, 'statut' => 'note']);
        $this->assertSame([$cc2->id], $this->verifier()->pluck('id')->all());

        Mail::assertSent(NouvellesNotes::class, 1);
        Mail::assertSent(NouvellesNotes::class, fn ($m) => $m->hasTo('moi@etu.unistra.fr')
            && $m->notes === ['S3 · S31 · Programmation système — CC2']);

        // Pas d'annonce en double
        $this->assertCount(0, $this->verifier());
        Mail::assertSent(NouvellesNotes::class, 1);
    }

    public function test_une_matiere_detaillee_en_evaluations_n_est_pas_annoncee_en_plus(): void
    {
        $this->verifier();
        Element::query()->update(['annoncee_le' => now()]); // base « déjà initialisée »
        $this->element('matiere', 'X', 'Témoin')->update(['annoncee_le' => now()]);

        $cc = $this->element('evaluation', 'S31', 'CC', $this->matiere->id);
        $this->matiere->update(['annoncee_le' => null]);
        $this->noter($cc, 9);
        $this->noter($this->matiere, 9);

        $this->assertSame([$cc->id], $this->verifier()->pluck('id')->all());
    }

    public function test_la_case_active_et_desactive_les_alertes(): void
    {
        $this->withSession(['etudiant' => 'moi@etu.unistra.fr']);

        $this->get('/releve')->assertOk()->assertSee('Me prévenir par e-mail');

        $this->post('/alertes', ['actif' => '1'])->assertRedirect();
        $this->assertTrue(Abonnement::where('email', 'moi@etu.unistra.fr')->exists());

        $this->post('/alertes', ['actif' => '0'])->assertRedirect();
        $this->assertFalse(Abonnement::where('email', 'moi@etu.unistra.fr')->exists());
    }
}

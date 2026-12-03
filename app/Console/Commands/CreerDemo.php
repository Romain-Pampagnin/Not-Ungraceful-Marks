<?php

namespace App\Console\Commands;

use App\Models\Element;
use App\Models\Etudiant;
use App\Models\Note;
use App\Models\Releve;
use App\Models\Synchronisation;
use App\Services\Stats\CompositionUe;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Crée une base SQLite séparée, remplie d'une promo fictive, pour faire des
 * démonstrations et des captures d'écran sans aucune donnée réelle.
 */
class CreerDemo extends Command
{
    protected $signature = 'notes:demo
        {--fichier=database/demo.sqlite : Base à créer (jamais la base principale)}
        {--etudiants=60 : Nombre d\'étudiants fictifs}
        {--force : Remplacer la base de démonstration si elle existe déjà}';

    protected $description = 'Crée une base de démonstration remplie de notes fictives';

    private const ANNEE = '2026/2027';

    private const SEMESTRE = 'S3';

    /** Matières du S3 : code => [intitulé, difficulté, évaluations [libellé => [coefficient, part de la promo déjà notée]]] */
    private const MATIERES = [
        'A31' => ['Analyse', 0.5, ['Contrôle' => [1, 1.0]]],
        'A32' => ['Qualité de développement', 1.0, ['Projet' => [1, 1.0]]],
        'C31' => ['Communication professionnelle', 1.5, ['Oral' => [1, 1.0]]],
        'D31' => ['SQL dans un langage de programmation', 0.0, ['Contrôle intermédiaire' => [1, 1.0], 'Contrôle final' => [1, 1.0]]],
        'E31' => ['Droit des contrats et du numérique', 0.5, ['Examen' => [1, 0.3]]],
        'G31' => ['Management des systèmes d\'information', 1.0, ['Dossier' => [1, 1.0]]],
        'L31' => ['Anglais professionnel', 1.0, ['Écrit' => [0.5, 1.0], 'Oral' => [0.5, 0.0]]],
        'M31' => ['Probabilités', -3.0, ['CC1' => [0.4, 1.0], 'CC2' => [0.6, 1.0]]],
        'M32' => ['Cryptographie et sécurité', -1.0, ['Contrôle' => [1, 1.0]]],
        'P31' => ['Développement efficace', 0.0, ['TP noté' => [1, 1.0]]],
        'S31' => ['Programmation système', 0.5, ['CC1' => [0.35, 1.0], 'CC2' => [0.65, 1.0]]],
        'S32' => ['Architecture des réseaux', -0.5, ['Contrôle' => [1, 0.0]]],
        'W31' => ['Développement Web', 1.5, ['Projet' => [1, 1.0]]],
        'PPP3' => ['Projet personnel et professionnel', 2.0, ['Rapport' => [1, 0.0]]],
        'SAÉ 3.1A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 1.0]]],
        'SAÉ 3.2A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 1.0]]],
        'SAÉ 3.3A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 0.0]]],
        'SAÉ 3.4A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 0.0]]],
        'SAÉ 3.5A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 0.0]]],
        'SAÉ 3.6A' => ['Développement d\'une application', 1.0, ['Livrable' => [1, 0.0]]],
    ];

    public function handle(CompositionUe $composition): int
    {
        $option = $this->option('fichier');
        $fichier = str_starts_with($option, '/') ? $option : base_path($option);
        $principale = config('database.connections.sqlite.database');

        if (realpath($fichier) && realpath($fichier) === realpath($principale)) {
            $this->error('Refusé : ce fichier est la base principale. Choisissez un autre --fichier.');

            return self::FAILURE;
        }
        if (file_exists($fichier) && ! $this->option('force')) {
            $this->error("{$this->option('fichier')} existe déjà. Ajoutez --force pour la remplacer.");

            return self::FAILURE;
        }

        // Base neuve, sur une connexion dédiée
        file_put_contents($fichier, '');
        config(['database.connections.demo' => [
            'driver' => 'sqlite', 'database' => $fichier, 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        config(['database.default' => 'demo']);
        DB::purge('demo');
        Artisan::call('migrate', ['--database' => 'demo', '--force' => true]);

        mt_srand(2026); // mêmes notes à chaque génération
        DB::connection('demo')->transaction(fn () => $this->remplir($composition, (int) $this->option('etudiants')));

        $this->info("Base de démonstration créée : {$this->option('fichier')}");
        $this->line('Numéro d\'anonymat conseillé pour les captures du relevé : <comment>A900001</comment>');
        $this->line('Pour l\'utiliser, voir docs/TECHNIQUE.md, section « Base de démonstration ».');

        return self::SUCCESS;
    }

    private function remplir(CompositionUe $composition, int $nombre): void
    {
        // Étudiants : un niveau général (le premier est un bon élève, pour les captures du relevé)
        $releves = [];
        $niveaux = [];
        for ($i = 1; $i <= $nombre; $i++) {
            $etudiant = Etudiant::create(['anonymat' => sprintf('A9%05d', $i)]);
            $releve = Releve::create([
                'etudiant_id' => $etudiant->id, 'annee' => self::ANNEE, 'semestre' => self::SEMESTRE,
                'parcours' => 'A', 'fichier' => "/{$etudiant->anonymat}.pdf", 'empreinte' => 'demo', 'importe_le' => now(),
            ]);
            $releves[$releve->id] = $releve;
            $niveaux[$releve->id] = $i === 1 ? 14.5 : $this->gauss(11, 2.8);
        }

        // Éléments, dans l'ordre d'un relevé : UE, puis matières suivies de leurs évaluations
        $ordre = 0;
        $ues = [];
        for ($n = 1; $n <= 6; $n++) {
            $ues[$n] = $this->element(Element::UE, "UE 3.{$n}", "UE 3.{$n}", null, null, $ordre++);
        }

        $valeurs = []; // element_id => [releve_id => note ou null]
        foreach (self::MATIERES as $code => [$intitule, $difficulte, $evaluations]) {
            $matiere = $this->element(Element::MATIERE, $code, $intitule, null, null, $ordre++);
            $notesMatiere = [];

            foreach ($evaluations as $libelle => [$coefficient, $partNotee]) {
                $evaluation = $this->element(Element::EVALUATION, $code, $libelle, $matiere->id, $coefficient, $ordre++);
                $notees = $partNotee >= 1 ? $releves : $this->tirage($releves, $partNotee);

                foreach ($releves as $id => $releve) {
                    $note = isset($notees[$id])
                        ? $this->note($niveaux[$id] + $difficulte + $this->gauss(0, 2.2))
                        : null;
                    $valeurs[$evaluation->id][$id] = $note;
                    if ($note !== null) {
                        $notesMatiere[$id][] = [$note, $coefficient];
                    }
                }
            }

            foreach ($releves as $id => $releve) {
                $valeurs[$matiere->id][$id] = isset($notesMatiere[$id]) ? $this->moyenne($notesMatiere[$id]) : null;
            }
        }

        // Moyennes d'UE à partir des coefficients de config/ue.php (incomplètes tant qu'il manque des matières)
        $elements = Element::all();
        $compo = $composition->rattacher($elements);
        $incompletes = [];
        foreach ($ues as $ue) {
            foreach ($releves as $id => $releve) {
                $parts = [];
                foreach ($compo['matieresParUe'][$ue->id] ?? [] as $m) {
                    $v = $valeurs[$m['element']->id][$id] ?? null;
                    if ($v === null) {
                        $incompletes[$ue->id][$id] = true;
                    } else {
                        $parts[] = [$v, $m['coef']];
                    }
                }
                $valeurs[$ue->id][$id] = $parts ? $this->moyenne($parts) : null;
            }
        }

        // Notes, avec rang et effectif comme sur les relevés officiels
        $lignes = [];
        foreach ($valeurs as $elementId => $parReleve) {
            $notees = array_filter($parReleve, fn ($v) => $v !== null);
            arsort($notees);
            $rangs = [];
            $precedente = null;
            $position = 0;
            foreach (array_keys($notees) as $k => $id) {
                $position = $notees[$id] === $precedente ? $position : $k + 1;
                $rangs[$id] = $position;
                $precedente = $notees[$id];
            }
            foreach ($parReleve as $id => $v) {
                $lignes[] = [
                    'releve_id' => $id, 'element_id' => $elementId, 'valeur' => $v,
                    'statut' => $v === null ? 'En attente' : (isset($incompletes[$elementId][$id]) ? 'incomplet' : 'note'),
                    'rang' => $rangs[$id] ?? null, 'effectif' => $v === null ? null : count($notees),
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($lignes, 500) as $paquet) {
            Note::insert($paquet);
        }

        // Notes déjà « annoncées » et une synchronisation récente, pour l'affichage
        Element::query()->update(['annoncee_le' => now()]);
        Synchronisation::create([
            'debut' => now(), 'fin' => now(), 'statut' => 'ok',
            'fichiers_vus' => $nombre, 'importes' => $nombre, 'inchanges' => 0,
        ]);
    }

    private function element(string $type, string $code, string $libelle, ?int $parent, ?float $coefficient, int $ordre): Element
    {
        return Element::create([
            'annee' => self::ANNEE, 'semestre' => self::SEMESTRE,
            'cle' => $type === Element::EVALUATION ? "{$code}|{$libelle}" : $code,
            'type' => $type, 'code' => $code, 'libelle' => $libelle,
            'parent_id' => $parent, 'coefficient' => $coefficient, 'ordre' => $ordre,
        ]);
    }

    /** Une partie de la promo, tirée au hasard. */
    private function tirage(array $releves, float $part): array
    {
        return array_filter($releves, fn () => mt_rand() / mt_getrandmax() < $part);
    }

    /** Note sur 20, arrondie au quart de point. */
    private function note(float $x): float
    {
        return round(max(0, min(20, $x)) * 4) / 4;
    }

    /** @param  list<array{0: float, 1: float}>  $notes  [note, coefficient] */
    private function moyenne(array $notes): float
    {
        $poids = array_sum(array_column($notes, 1));

        return round(array_sum(array_map(fn ($n) => $n[0] * $n[1], $notes)) / $poids, 3);
    }

    /** Tirage selon une loi normale (Box-Muller). */
    private function gauss(float $moyenne, float $ecart): float
    {
        $u = max(mt_rand() / mt_getrandmax(), 1e-9);
        $v = mt_rand() / mt_getrandmax();

        return $moyenne + $ecart * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }
}

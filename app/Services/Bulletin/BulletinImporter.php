<?php

namespace App\Services\Bulletin;

use App\Models\Element;
use App\Models\Etudiant;
use App\Models\Releve;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Enregistre en base le contenu d'un relevé PDF.
 * Réimporter un relevé remplace toutes ses notes (les PDF sont provisoires).
 */
class BulletinImporter
{
    public function __construct(private BulletinParser $parser) {}

    public function importer(string $cheminPdf, string $fichierSeafile, ?string $empreinte = null): Releve
    {
        $donnees = $this->parser->parseFile($cheminPdf);
        $meta = $donnees['meta'];

        // Le nom du PDF fait foi pour l'anonymat ; l'en-tête sert de contrôle
        $anonymat = pathinfo($fichierSeafile, PATHINFO_FILENAME);
        if ($meta['anonymat'] && $meta['anonymat'] !== $anonymat) {
            throw new RuntimeException("Anonymat incohérent : fichier {$anonymat}, en-tête {$meta['anonymat']}");
        }
        if (! $meta['semestre'] || ! $donnees['lignes']) {
            throw new RuntimeException('Relevé illisible : en-tête ou tableaux introuvables');
        }

        return DB::transaction(function () use ($donnees, $meta, $anonymat, $fichierSeafile, $empreinte) {
            $etudiant = Etudiant::firstOrCreate(['anonymat' => $anonymat]);

            $releve = Releve::updateOrCreate(
                ['etudiant_id' => $etudiant->id, 'annee' => $meta['annee'], 'semestre' => $meta['semestre']],
                ['parcours' => $meta['parcours'], 'fichier' => $fichierSeafile, 'empreinte' => $empreinte, 'importe_le' => now()],
            );

            $releve->notes()->delete();

            $matieres = []; // code => id de l'élément matière, pour rattacher les évaluations
            $notes = [];
            foreach ($donnees['lignes'] as $ordre => $ligne) {
                $element = $this->element($ligne, $meta, $ordre, $matieres);

                $notes[] = [
                    'releve_id' => $releve->id,
                    'element_id' => $element->id,
                    'valeur' => $ligne['note'],
                    'statut' => $ligne['statut'],
                    'rang' => $ligne['rang'],
                    'effectif' => $ligne['effectif'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $releve->notes()->insert($notes);

            return $releve;
        });
    }

    private function element(array $ligne, array $meta, int $ordre, array &$matieres): Element
    {
        $type = $ligne['type'];
        $estFeuille = in_array($type, [Element::EVALUATION, Element::SOUS_MOYENNE], true);
        $cle = $estFeuille ? $ligne['code'].'|'.$ligne['evaluation'] : $ligne['code'];

        $element = Element::firstOrCreate(
            ['annee' => $meta['annee'], 'semestre' => $meta['semestre'], 'cle' => $cle],
            [
                'type' => $type,
                'code' => $ligne['code'],
                'libelle' => $estFeuille ? $ligne['evaluation'] : $ligne['intitule'],
                'parent_id' => $estFeuille ? ($matieres[$ligne['code']] ?? null) : null,
                'coefficient' => $ligne['coefficient'],
                'ordre' => $ordre,
            ],
        );

        if ($type === Element::MATIERE) {
            $matieres[$ligne['code']] = $element->id;
        }

        return $element;
    }
}

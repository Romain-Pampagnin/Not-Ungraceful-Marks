<?php

namespace App\Services\Bulletin;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Lit un relevé ZGestion (PDF) et renvoie ses lignes structurées.
 *
 * S'appuie sur `pdftotext -bbox` (paquet poppler-utils), qui donne chaque mot
 * avec sa position. Le filigrane « Sans valeur légale » est écrit en très
 * grand : on l'écarte en ne gardant que les hauteurs de texte du relevé.
 */
class BulletinParser
{
    /** Hauteurs de mot (en points) observées dans les relevés ZGestion. */
    private const HAUTEUR_CORPS = [8.0, 8.7];   // lignes des tableaux (9 pt)

    private const HAUTEUR_ENTETE = [9.0, 9.6];  // « Anonymat : … » (10 pt)

    private const HAUTEUR_TITRE = [9.9, 10.6];  // titres de section (11 pt)

    public function __construct(private string $pdftotext = 'pdftotext') {}

    /**
     * @return array{meta: array<string, ?string>, lignes: list<array<string, mixed>>}
     */
    public function parseFile(string $chemin): array
    {
        $resultat = Process::timeout(60)->run([$this->pdftotext, '-bbox', $chemin, '-']);

        if ($resultat->failed()) {
            throw new RuntimeException('pdftotext a échoué : '.trim($resultat->errorOutput()));
        }

        return $this->parseBbox($resultat->output());
    }

    /**
     * Analyse la sortie HTML de `pdftotext -bbox`.
     *
     * @return array{meta: array<string, ?string>, lignes: list<array<string, mixed>>}
     */
    public function parseBbox(string $html): array
    {
        $meta = ['anonymat' => null, 'annee' => null, 'semestre' => null, 'parcours' => null];
        $lignes = [];
        $section = null;   // [code, intitulé] ou ['UE', …]
        $colonnes = null;  // abscisses des colonnes Résultat / Précisions / Note / Rang

        preg_match_all('#<page[^>]*>(.*?)</page>#s', $html, $pages);

        foreach ($pages[1] as $page) {
            foreach ($this->lignesDeLaPage($page) as [$type, $mots]) {
                $texte = implode(' ', array_column($mots, 't'));

                if ($type === 'entete') {
                    if (preg_match('/Anonymat\s*:\s*(\S+)\s*·\s*(\S+)\s*·\s*(\S+)\s*·\s*(\S+)/u', $texte, $m)) {
                        $meta = ['anonymat' => $m[1], 'annee' => $m[2], 'semestre' => $m[3], 'parcours' => $m[4]];
                    }

                    continue;
                }

                if ($type === 'titre') {
                    if (str_contains($texte, '—')) {          // « UE — moyennes estimées »
                        $section = ['UE', $texte];
                    } else {
                        $parts = preg_split('/\s*·\s*/u', $texte, 2);
                        $section = [$parts[0], $parts[1] ?? $parts[0]];
                    }

                    continue;
                }

                // Ligne de tableau
                if ($section === null) {
                    continue; // légende en haut de page
                }

                if ($mots[0]['t'] === 'Résultat') {
                    $colonnes = [];
                    foreach ($mots as $mot) {
                        if (in_array($mot['t'], ['Résultat', 'Précisions', 'Note', 'Rang'], true)) {
                            $colonnes[] = $mot['x'];
                        }
                    }

                    continue;
                }

                if (! $colonnes || count($colonnes) !== 4) {
                    continue;
                }

                $lignes[] = $this->ligne($section, $this->cellules($mots, $colonnes));
            }
        }

        return ['meta' => $meta, 'lignes' => $lignes];
    }

    /**
     * Regroupe les mots d'une page en lignes, triées de haut en bas.
     *
     * @return list<array{0: string, 1: list<array{x: float, t: string}>}>
     */
    private function lignesDeLaPage(string $page): array
    {
        preg_match_all(
            '#<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="[\d.]+" yMax="([\d.]+)">(.*?)</word>#s',
            $page,
            $m,
            PREG_SET_ORDER
        );

        $groupes = [];
        foreach ($m as [, $x, $y, $yMax, $texte]) {
            $hauteur = (float) $yMax - (float) $y;
            $type = match (true) {
                $this->entre($hauteur, self::HAUTEUR_CORPS) => 'corps',
                $this->entre($hauteur, self::HAUTEUR_ENTETE) => 'entete',
                $this->entre($hauteur, self::HAUTEUR_TITRE) => 'titre',
                default => null, // filigrane, pied de page, titre du document
            };
            if ($type === null) {
                continue;
            }
            $cle = sprintf('%07.1f|%s', round((float) $y), $type);
            $groupes[$cle][] = ['x' => (float) $x, 't' => html_entity_decode($texte, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
        }

        ksort($groupes);

        $lignes = [];
        foreach ($groupes as $cle => $mots) {
            usort($mots, fn ($a, $b) => $a['x'] <=> $b['x']);
            $lignes[] = [explode('|', $cle)[1], $mots];
        }

        return $lignes;
    }

    /** @return array{0: string, 1: string, 2: string, 3: string} */
    private function cellules(array $mots, array $colonnes): array
    {
        $cellules = ['', '', '', ''];
        foreach ($mots as $mot) {
            $i = 0;
            foreach ($colonnes as $j => $x) {
                if ($mot['x'] >= $x - 3) {
                    $i = $j;
                }
            }
            $cellules[$i] = trim($cellules[$i].' '.$mot['t']);
        }

        return $cellules;
    }

    private function ligne(array $section, array $cellules): array
    {
        [$libelle, $precisions, $noteTexte, $rangTexte] = $cellules;
        $estUe = $section[0] === 'UE';

        [$note, $statut] = $this->note($noteTexte);
        preg_match('/coeff\.\s*([\d.,]+)/iu', $precisions, $coef);
        preg_match('/^(\d+)\s*(?:\/\s*(\d+))?/', $rangTexte, $rang);

        $type = match (true) {
            $estUe => 'ue',
            $libelle === 'Moyenne globale' => 'matiere',
            $precisions !== '' => 'evaluation',
            default => 'sous_moyenne', // ex. « Écrit » : moyenne par type d'épreuve
        };

        return [
            'type' => $type,
            'code' => $estUe ? $libelle : $section[0],
            'intitule' => $estUe ? $precisions : $section[1],
            'evaluation' => $libelle,
            'precisions' => $precisions,
            'coefficient' => $coef ? (float) str_replace(',', '.', $coef[1]) : null,
            'note' => $note,
            'statut' => $statut,
            'rang' => isset($rang[1]) ? (int) $rang[1] : null,
            'effectif' => isset($rang[2]) && $rang[2] !== '' ? (int) $rang[2] : null,
        ];
    }

    /** @return array{0: ?float, 1: string} [valeur, statut] */
    private function note(string $texte): array
    {
        $parts = array_map('trim', explode('·', $texte, 2));
        $valeur = $parts[0];
        $suffixe = mb_strtolower($parts[1] ?? '');

        if (preg_match('/^-?\d+(?:[.,]\d+)?$/', $valeur)) {
            return [(float) str_replace(',', '.', $valeur), $suffixe ?: 'note']; // « 19,63 · Incomplet »
        }
        if (mb_strtoupper($valeur) === 'ABI') {
            return [0.0, 'ABI']; // légende du relevé : ABI = 0
        }
        if (in_array($valeur, ['', '—', '-'], true)) {
            return [null, 'vide'];
        }

        return [null, $valeur]; // Non concerné, Non importé, En attente, ABJ, Dispensé…
    }

    private function entre(float $v, array $bornes): bool
    {
        return $v >= $bornes[0] && $v <= $bornes[1];
    }
}

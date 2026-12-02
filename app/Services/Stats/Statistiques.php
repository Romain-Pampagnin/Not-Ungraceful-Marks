<?php

namespace App\Services\Stats;

use App\Models\Synchronisation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques de la promotion par élément (UE, matière, évaluation).
 *
 * Chaque statistique ne porte que sur les étudiants qui ont une note pour
 * cet élément : les effectifs varient donc d'une évaluation à l'autre.
 * ABI compte 0 (déjà converti à l'import) ; ABJ, dispenses et attentes sont exclus.
 */
class Statistiques
{
    /**
     * @return array<int, array<string, mixed>> indexé par element_id
     */
    public function pourGroupe(?string $annee, ?string $semestre): array
    {
        $version = Synchronisation::derniere()?->id ?? 0; // le cache change à chaque synchro
        $cle = 'stats:'.md5(json_encode([$version, $annee, $semestre]));

        return Cache::remember($cle, now()->addDay(), function () use ($annee, $semestre) {
            $valeurs = DB::table('notes')
                ->join('releves', 'releves.id', '=', 'notes.releve_id')
                ->whereNotNull('notes.valeur')
                ->when($annee, fn ($q) => $q->where('releves.annee', $annee))
                ->when($semestre, fn ($q) => $q->where('releves.semestre', $semestre))
                ->get(['notes.element_id', 'notes.valeur'])
                ->groupBy('element_id');

            return $valeurs
                ->map(fn ($lignes) => self::decrire($lignes->pluck('valeur')->map(fn ($v) => (float) $v)->all()))
                ->all();
        });
    }

    /**
     * Statistiques descriptives d'une liste de notes.
     *
     * @param  list<float>  $notes
     */
    public static function decrire(array $notes): array
    {
        $n = count($notes);
        if ($n === 0) {
            return ['n' => 0];
        }

        sort($notes);
        $moyenne = array_sum($notes) / $n;
        $variance = array_sum(array_map(fn ($x) => ($x - $moyenne) ** 2, $notes)) / $n;

        return [
            'n' => $n,
            'moyenne' => $moyenne,
            'mediane' => self::quantile($notes, 0.5),
            'q1' => self::quantile($notes, 0.25),
            'q3' => self::quantile($notes, 0.75),
            'min' => $notes[0],
            'max' => $notes[$n - 1],
            'ecart_type' => sqrt($variance),
            'reussite' => count(array_filter($notes, fn ($x) => $x >= 10)) / $n,
            'valeurs' => $notes, // triées, pour l'histogramme
        ];
    }

    /** Part du groupe (0–1) qui a une note strictement inférieure à $note. */
    public static function partEnDessous(array $stats, float $note): ?float
    {
        if (($stats['n'] ?? 0) === 0) {
            return null;
        }

        return count(array_filter($stats['valeurs'], fn ($x) => $x < $note)) / $stats['n'];
    }

    /** Quantile par interpolation linéaire sur une liste triée. */
    private static function quantile(array $tries, float $p): float
    {
        $i = (count($tries) - 1) * $p;
        $bas = (int) floor($i);
        $haut = (int) ceil($i);

        return $tries[$bas] + ($tries[$haut] - $tries[$bas]) * ($i - $bas);
    }
}

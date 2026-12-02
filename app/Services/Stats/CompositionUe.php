<?php

namespace App\Services\Stats;

use App\Models\Element;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Relie les matières aux UE à partir des coefficients de config/ue.php.
 */
class CompositionUe
{
    /** @var array<string, array<string, array<int, float>>> semestre => code normalisé => [n° UE => coeff.] */
    private array $table = [];

    public function __construct(array $config)
    {
        foreach ($config as $semestre => $matieres) {
            foreach ($matieres as $code => $coefficients) {
                $this->table[$semestre][self::normaliser($code)] = array_map('floatval', $coefficients);
            }
        }
    }

    /** « SAÉ 3.1A », « S3.01 » → « SAE3.1 » ; « PPP3 » → « PPP » ; « Portfolio4 » → « PORTFOLIO ». */
    public static function normaliser(string $code): string
    {
        $c = preg_replace('/\s+/', '', mb_strtoupper(Str::ascii($code)));

        if (preg_match('/^S(?:AE)?(\d)\.(?:[A-Z]\.)?0*(\d+)[A-Z]?$/', $c, $m)) {
            return "SAE{$m[1]}.{$m[2]}";
        }

        return preg_replace('/^(PPP|PORTFOLIO)\d*$/', '$1', $c);
    }

    /** « UE 3.2 » → 2 */
    public static function numeroUe(string $code): ?int
    {
        return preg_match('/(\d+)\s*$/', $code, $m) ? (int) $m[1] : null;
    }

    /**
     * Rattache les matières aux UE pour un ensemble d'éléments (un ou plusieurs semestres).
     *
     * @param  Collection<int, Element>  $elements  UE et matières (les autres types sont ignorés)
     * @return array{
     *     matieresParUe: array<int, list<array{element: Element, coef: float, poids: float}>>,
     *     uesParMatiere: array<int, list<array{element: Element, coef: float, poids: float}>>,
     *     totaux: array<int, float>
     * } indexés par id d'élément
     */
    public function rattacher(Collection $elements): array
    {
        $resultat = ['matieresParUe' => [], 'uesParMatiere' => [], 'totaux' => []];

        foreach ($elements->groupBy(fn (Element $e) => $e->annee.'|'.$e->semestre) as $groupe) {
            $semestre = $groupe->first()->semestre;
            $table = $this->table[$semestre] ?? [];
            $ues = $groupe->where('type', Element::UE)->keyBy(fn (Element $e) => self::numeroUe($e->code));

            foreach ($ues as $numero => $ue) {
                $resultat['totaux'][$ue->id] = array_sum(array_map(fn ($c) => $c[$numero] ?? 0, $table));
            }

            foreach ($groupe->where('type', Element::MATIERE) as $matiere) {
                foreach ($table[self::normaliser($matiere->code)] ?? [] as $numero => $coef) {
                    $ue = $ues->get($numero);
                    if (! $ue) {
                        continue;
                    }
                    $poids = $coef / ($resultat['totaux'][$ue->id] ?: 1);
                    $resultat['matieresParUe'][$ue->id][] = ['element' => $matiere, 'coef' => $coef, 'poids' => $poids];
                    $resultat['uesParMatiere'][$matiere->id][] = ['element' => $ue, 'coef' => $coef, 'poids' => $poids];
                }
            }
        }

        foreach ($resultat['matieresParUe'] as &$liste) {
            usort($liste, fn ($a, $b) => $b['coef'] <=> $a['coef']);
        }

        return $resultat;
    }
}

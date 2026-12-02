<?php

namespace App\Http\Controllers;

use App\Models\Element;
use App\Models\Releve;
use App\Services\Stats\CompositionUe;
use App\Services\Stats\Statistiques;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public const NIVEAUX = [Element::UE => 'UE', Element::MATIERE => 'Matières', Element::EVALUATION => 'Évaluations'];

    public function index(Request $request, Statistiques $statistiques, CompositionUe $composition): View
    {
        $filtres = $request->validate([
            'annee' => ['nullable', 'string', 'max:16'],
            'semestre' => ['nullable', 'string', 'max:8'],
            'ue' => ['nullable', 'integer'],
            'niveau' => ['nullable', 'in:'.implode(',', array_keys(self::NIVEAUX))],
            'tout' => ['nullable', 'boolean'],
        ]);

        $annees = Releve::distinct()->orderByDesc('annee')->pluck('annee');
        $annee = $filtres['annee'] ?? $annees->first();
        $semestre = $filtres['semestre'] ?? null;
        $niveau = $filtres['niveau'] ?? Element::MATIERE;
        $tout = (bool) ($filtres['tout'] ?? false);

        $stats = $statistiques->pourGroupe($annee, $semestre);

        $duGroupe = Element::where('annee', $annee)
            ->when($semestre, fn ($q) => $q->where('semestre', $semestre))
            ->orderBy('semestre')->orderBy('ordre')
            ->get();
        $compo = $composition->rattacher($duGroupe);
        $ues = $duGroupe->where('type', Element::UE)->values();
        $ue = $ues->firstWhere('id', (int) ($filtres['ue'] ?? 0));

        // Avec une UE choisie : seulement ce qui compte dans cette UE, par coefficient décroissant
        $coefs = $ue ? collect($compo['matieresParUe'][$ue->id] ?? [])->mapWithKeys(fn ($m) => [$m['element']->id => $m]) : null;

        $elements = $duGroupe->where('type', $niveau)
            ->when($ue, fn ($c) => match ($niveau) {
                Element::UE => $c->where('id', $ue->id),
                Element::MATIERE => $c->filter(fn ($e) => $coefs->has($e->id))->sortByDesc(fn ($e) => $coefs[$e->id]['coef']),
                default => $c->filter(fn ($e) => $coefs->has($e->parent_id)),
            })
            ->when(! $tout, fn ($c) => $c->filter(fn ($e) => ($stats[$e->id]['n'] ?? 0) > 0));

        return view('promotion.index', [
            'elements' => $elements,
            'stats' => $stats,
            'compo' => $compo,
            'coefs' => $coefs,
            'niveau' => $niveau,
            'niveaux' => self::NIVEAUX,
            'tout' => $tout,
            'annee' => $annee,
            'semestre' => $semestre,
            'ue' => $ue,
            'ues' => $ues,
            'annees' => $annees,
            'semestres' => Releve::where('annee', $annee)->distinct()->orderBy('semestre')->pluck('semestre'),
        ]);
    }
}

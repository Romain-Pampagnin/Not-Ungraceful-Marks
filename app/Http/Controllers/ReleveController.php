<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Element;
use App\Models\Etudiant;
use App\Models\Releve;
use App\Services\Stats\CompositionUe;
use App\Services\Stats\Statistiques;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReleveController extends Controller
{
    /** Reçoit le numéro (POST), le garde en session et revient sur la page relevé. */
    public function choisir(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'anonymat' => ['required', 'string', 'max:32'],
            'releve' => ['nullable', 'integer'],
            'tout' => ['nullable', 'boolean'],
        ]);

        $request->session()->put('anonymat', mb_strtoupper(trim($donnees['anonymat'])));

        return redirect()->route('releve', array_filter([
            'releve' => $donnees['releve'] ?? null,
            'tout' => ! empty($donnees['tout']) ? 1 : null,
        ]));
    }

    public function show(Request $request, Statistiques $statistiques, CompositionUe $composition): View
    {
        $donnees = $request->validate([
            'releve' => ['nullable', 'integer'],
            'tout' => ['nullable', 'boolean'],
        ]);

        $anonymat = (string) $request->session()->get('anonymat', '');
        $tout = (bool) ($donnees['tout'] ?? false);
        $vue = compact('anonymat', 'tout') + [
            'releve' => null,
            'erreur' => null,
            'abonne' => Abonnement::where('email', $request->session()->get('etudiant'))->exists(),
        ];

        if ($anonymat === '') {
            return view('releve.show', $vue);
        }

        $etudiant = Etudiant::where('anonymat', $anonymat)->first();
        $releves = $etudiant?->releves()->orderByDesc('annee')->orderByDesc('semestre')->get() ?? collect();

        if ($releves->isEmpty()) {
            $request->session()->forget('anonymat');

            return view('releve.show', ['erreur' => "Aucun relevé trouvé pour « {$anonymat} ». Vérifiez le numéro : c'est le nom de votre fichier PDF."] + $vue);
        }

        $releve = $releves->firstWhere('id', (int) ($donnees['releve'] ?? 0)) ?? $releves->first();

        $stats = $statistiques->pourGroupe($releve->annee, $releve->semestre);
        $notes = $releve->notes()->get()->keyBy('element_id');
        $elements = Element::where('annee', $releve->annee)
            ->where('semestre', $releve->semestre)
            ->orderBy('ordre')
            ->get();
        $compo = $composition->rattacher($elements);

        $aNote = fn (Element $e) => $notes->get($e->id)?->valeur !== null;
        $visible = fn (Element $e) => $tout || $aNote($e) || ($stats[$e->id]['n'] ?? 0) > 0;

        $matieresNotees = $elements->where('type', Element::MATIERE)->filter($aNote);
        $evaluations = $elements->where('type', Element::EVALUATION);

        // Part des coefficients de chaque UE déjà couverte par une note de l'étudiant
        $avancement = [];
        foreach ($compo['matieresParUe'] as $ueId => $liste) {
            $note = collect($liste)->filter(fn ($m) => $aNote($m['element']))->sum('coef');
            $avancement[$ueId] = ($compo['totaux'][$ueId] ?? 0) > 0 ? $note / $compo['totaux'][$ueId] : null;
        }

        return view('releve.show', [
            'releve' => $releve,
            'releves' => $releves,
            'notes' => $notes,
            'stats' => $stats,
            'compo' => $compo,
            'avancement' => $avancement,
            'visible' => $visible,
            'ues' => $elements->where('type', Element::UE)->filter($visible),
            'matieres' => $elements->where('type', Element::MATIERE)->filter($visible),
            'evaluationsParMatiere' => $evaluations->filter($visible)->groupBy('parent_id'),
            'resume' => [
                'evaluations' => $evaluations->count(),
                'evaluations_notees' => $evaluations->filter($aNote)->count(),
                'matieres_notees' => $matieresNotees->count(),
                'au_dessus_mediane' => $matieresNotees
                    ->filter(fn ($e) => $notes[$e->id]->valeur >= ($stats[$e->id]['mediane'] ?? INF))
                    ->count(),
                'groupe' => Releve::where('annee', $releve->annee)->where('semestre', $releve->semestre)->count(),
            ],
        ] + $vue);
    }
}

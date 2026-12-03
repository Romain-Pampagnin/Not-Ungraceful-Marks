<?php

namespace App\Services\Annonces;

use App\Mail\NouvellesNotes;
use App\Models\Abonnement;
use App\Models\Element;
use App\Models\Releve;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Repère les notes nouvellement publiées et prévient les abonnés par e-mail.
 *
 * Une note est « publiée » quand elle figure dans plus de la moitié des relevés de
 * son semestre. On regarde les évaluations, et les matières notées sans évaluation
 * détaillée (sinon une même note serait annoncée deux fois). Chaque élément n'est
 * annoncé qu'une fois (colonne elements.annoncee_le).
 */
class AnnonceNotes
{
    public const SEUIL = 0.5;

    /**
     * @param  callable(string): void|null  $journal
     * @return Collection<int, Element> les éléments annoncés
     */
    public function verifier(?callable $journal = null): Collection
    {
        $journal ??= fn () => null;
        $publies = $this->nouvellementPublies();

        if ($publies->isEmpty()) {
            return $publies;
        }

        // Tout premier passage (installation, base neuve) : on enregistre l'existant sans écrire à personne
        $premierPassage = ! Element::whereNotNull('annoncee_le')->exists();
        Element::whereIn('id', $publies->pluck('id'))->update(['annoncee_le' => now()]);

        if ($premierPassage) {
            $journal("{$publies->count()} notes déjà publiées enregistrées (premier passage, aucun e-mail envoyé)");

            return collect();
        }

        $destinataires = $this->destinataires();
        $journal(sprintf('%d nouvelle(s) note(s) publiée(s), e-mail à %d abonné(s)', $publies->count(), count($destinataires)));

        foreach ($destinataires as $email) {
            try {
                Mail::to($email)->send(new NouvellesNotes($this->libelles($publies), route('releve')));
            } catch (Throwable $e) {
                Log::warning('Envoi de l\'annonce impossible', ['exception' => $e]);
                $journal('ERREUR   envoi à un abonné : '.$e->getMessage());
            }
        }

        return $publies;
    }

    /** @return Collection<int, Element> */
    private function nouvellementPublies(): Collection
    {
        $effectifs = Releve::selectRaw('annee, semestre, count(*) as n')
            ->groupBy('annee', 'semestre')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->annee.'|'.$r->semestre => (int) $r->n]);

        return Element::whereNull('annoncee_le')
            ->whereIn('type', [Element::EVALUATION, Element::MATIERE])
            ->withCount([
                'notes as notes_publiees' => fn ($q) => $q->whereNotNull('valeur'),
                'enfants as evaluations' => fn ($q) => $q->where('type', Element::EVALUATION),
            ])
            ->with('parent')
            ->orderBy('semestre')->orderBy('ordre')
            ->get()
            ->filter(fn (Element $e) => $e->type === Element::EVALUATION || $e->evaluations === 0)
            ->filter(fn (Element $e) => $e->notes_publiees > self::SEUIL * ($effectifs[$e->annee.'|'.$e->semestre] ?? PHP_INT_MAX))
            ->values();
    }

    /**
     * Abonnés encore autorisés à accéder au site.
     *
     * @return list<string>
     */
    private function destinataires(): array
    {
        $domaines = config('acces.domaines');
        $adresses = config('acces.adresses');

        return Abonnement::orderBy('id')->pluck('email')
            ->filter(fn ($email) => in_array(Str::after($email, '@'), $domaines, true))
            ->filter(fn ($email) => ! $adresses || in_array($email, $adresses, true))
            ->values()
            ->all();
    }

    /** « S3 · S31 · Programmation système — CC2 » */
    private function libelles(Collection $elements): array
    {
        return $elements->map(fn (Element $e) => $e->type === Element::EVALUATION && $e->parent
            ? "{$e->semestre} · {$e->parent->nom_complet} — {$e->libelle}"
            : "{$e->semestre} · {$e->nom_complet}"
        )->all();
    }
}

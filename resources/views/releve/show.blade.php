@extends('layouts.app')

@use('App\Support\Format', 'F')

@section('titre', $releve ? 'Relevé '.$anonymat : 'Mon relevé')

@section('contenu')
    <form class="who" method="post" action="{{ route('releve.choisir') }}" data-anonymat>
        @csrf
        <label class="f">Numéro d'anonymat
            <input type="text" name="anonymat" value="{{ old('anonymat', $anonymat) }}" autocomplete="off" spellcheck="false" required>
        </label>
        <button type="submit">Afficher mon relevé</button>
        @if ($releve && $releves->count() > 1)
            <label class="f">Relevé
                <select name="releve">
                    @foreach ($releves as $r)
                        <option value="{{ $r->id }}" @selected($r->id === $releve->id)>{{ $r->semestre }} · {{ $r->annee }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if ($tout)<input type="hidden" name="tout" value="1">@endif
    </form>

    <form class="alertes" method="post" action="{{ route('alertes') }}" data-alertes>
        @csrf
        <input type="hidden" name="actif" value="0">
        <label class="case">
            <input type="checkbox" name="actif" value="1" @checked($abonne)>
            <span>
                <b>Me prévenir par e-mail quand une nouvelle note est publiée</b>
                <small>Une note est considérée comme publiée quand plus de la moitié de la promo l'a reçue.
                    Votre adresse n'est conservée que tant que la case est cochée.</small>
            </span>
        </label>
        <noscript><button type="submit">Enregistrer</button></noscript>
    </form>
    @if (session('abonnement'))
        <p class="ok" role="status">{{ session('abonnement') }}</p>
    @endif

    @if ($erreur)
        <p class="msg">{{ $erreur }}</p>
    @elseif (! $releve)
        <p class="empty">Saisissez votre numéro d'anonymat (le nom de votre fichier PDF) pour voir vos notes.</p>
    @else
        <div class="cards">
            <div><small>Numéro</small><b>{{ $anonymat }}</b><small>{{ $releve->semestre }} · {{ $releve->annee }}</small></div>
            <div><small>Évaluations notées</small><b>{{ $resume['evaluations_notees'] }} / {{ $resume['evaluations'] }}</b><small>les autres sont en attente</small></div>
            <div><small>Matières au-dessus de la médiane</small><b>{{ $resume['au_dessus_mediane'] }} / {{ $resume['matieres_notees'] }}</b><small>parmi celles déjà notées</small></div>
            <div><small>Comparé à</small><b>{{ $resume['groupe'] }}</b><small>relevés du semestre</small></div>
        </div>

        <div class="tools">
            @include('partials.legende', ['avecNote' => true])
            <a class="lien" href="{{ request()->fullUrlWithQuery(['tout' => $tout ? null : 1]) }}">
                {{ $tout ? "Masquer ce qui n'a pas encore de note" : "Afficher aussi ce qui n'a pas encore de note" }}
            </a>
        </div>

        @php
            $entete = '<thead><tr><th class="l">Intitulé</th><th>Ma note</th><th>Rang officiel</th><th>Moy. promo</th><th>Médiane</th><th>Écart à la moy.</th><th>Devant</th><th>Position sur 20</th></tr></thead>';
        @endphp

        <h2>Unités d'enseignement</h2>
        <p class="aide">Chaque UE est suivie des matières qui la composent, avec leur coefficient et leur part dans l'UE.</p>
        <div class="scroll"><table>
            {!! $entete !!}
            <tbody>
            @forelse ($ues as $element)
                @php
                    $composantes = collect($compo['matieresParUe'][$element->id] ?? [])->filter(fn ($m) => $visible($m['element']));
                    $part = $avancement[$element->id] ?? null;
                @endphp
                @include('partials.ligne-releve', [
                    'classe' => 'ue',
                    'titre' => null,
                    'liens' => [],
                    'sous' => $part === null ? null : count($compo['matieresParUe'][$element->id]).' matières · '.F::pourcent($part).' des coefficients déjà notés pour vous',
                ])
                @foreach ($composantes as $m)
                    @include('partials.ligne-releve', [
                        'element' => $m['element'],
                        'classe' => 'ev',
                        'titre' => $m['element']->nom_complet,
                        'liens' => [],
                        'sous' => 'coeff. '.F::nombre($m['coef']).' · '.F::pourcent($m['poids']).' de l\'UE',
                    ])
                @endforeach
            @empty
                <tr><td colspan="8" class="l empty">Aucune moyenne d'UE pour l'instant.</td></tr>
            @endforelse
            </tbody>
        </table></div>

        <h2>Matières et évaluations</h2>
        <p class="aide">Les étiquettes indiquent dans quelles UE compte chaque matière, et avec quel coefficient.</p>
        <div class="scroll"><table>
            {!! $entete !!}
            <tbody>
            @forelse ($matieres as $matiere)
                @include('partials.ligne-releve', ['element' => $matiere, 'classe' => 'mat', 'titre' => null, 'sous' => null, 'liens' => $compo['uesParMatiere'][$matiere->id] ?? []])
                @foreach ($evaluationsParMatiere->get($matiere->id, collect()) as $element)
                    @include('partials.ligne-releve', ['classe' => 'ev', 'titre' => null, 'sous' => null, 'liens' => []])
                @endforeach
            @empty
                <tr><td colspan="8" class="l empty">Aucune note de matière pour l'instant.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    @endif
@endsection

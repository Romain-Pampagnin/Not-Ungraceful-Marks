@extends('layouts.app')
@use('App\Support\Format', 'F')

@section('titre', 'Statistiques de la promo')

@section('filtres')
    <form class="filters" method="get" action="{{ route('promotion') }}" data-auto>
        <input type="hidden" name="niveau" value="{{ $niveau }}">
        @if ($tout)<input type="hidden" name="tout" value="1">@endif
        <label class="f">Année
            <select name="annee">
                @foreach ($annees as $a)<option value="{{ $a }}" @selected($a === $annee)>{{ $a }}</option>@endforeach
            </select>
        </label>
        <label class="f">Semestre
            <select name="semestre">
                <option value="">Tous</option>
                @foreach ($semestres as $sem)<option value="{{ $sem }}" @selected($sem === $semestre)>{{ $sem }}</option>@endforeach
            </select>
        </label>
        <label class="f">UE
            <select name="ue">
                <option value="">Toutes</option>
                @foreach ($ues as $u)<option value="{{ $u->id }}" @selected($u->id === $ue?->id)>{{ $u->code }}@if (! $semestre) ({{ $u->semestre }})@endif</option>@endforeach
            </select>
        </label>
        <noscript><button type="submit">Filtrer</button></noscript>
    </form>
@endsection

@section('contenu')
    <div class="tools">
        <nav class="seg" aria-label="Niveau">
            @foreach ($niveaux as $cle => $libelle)
                <a href="{{ request()->fullUrlWithQuery(['niveau' => $cle]) }}" @if ($niveau === $cle) aria-current="true" @endif>{{ $libelle }}</a>
            @endforeach
        </nav>
        <input type="search" data-filtre="#tp" placeholder="Filtrer : code ou intitulé" aria-label="Filtrer les lignes">
        <a class="lien" href="{{ request()->fullUrlWithQuery(['tout' => $tout ? null : 1]) }}">
            {{ $tout ? "Masquer ce qui n'a pas encore de note" : "Afficher aussi ce qui n'a pas encore de note" }}
        </a>
    </div>

    @if ($ue)
        <p class="aide">Seuls les éléments qui comptent dans <b>{{ $ue->code }}</b> sont affichés{{ $niveau === 'matiere' ? ', du plus gros coefficient au plus petit' : '' }}. <a class="lien" href="{{ request()->fullUrlWithQuery(['ue' => null]) }}">Voir toutes les UE</a></p>
    @endif
    @include('partials.legende')

    <div class="scroll">
        <table id="tp" class="triable">
            <thead>
            <tr>
                <th class="l" data-tri="texte">Intitulé</th>
                <th data-tri>Notes</th>
                <th data-tri>Moyenne</th>
                <th data-tri>Médiane</th>
                <th data-tri>Min</th>
                <th data-tri>Max</th>
                <th data-tri>Écart-type</th>
                <th data-tri>≥ 10</th>
                <th>Répartition sur 20</th>
                @if ($niveau === 'ue')
                    <th class="l">Composition</th>
                @elseif ($ue && $niveau === 'matiere')
                    <th data-tri>Coeff. dans {{ $ue->code }}</th>
                @else
                    <th class="l">Compte dans</th>
                @endif
            </tr>
            </thead>
            <tbody>
            @forelse ($elements as $element)
                @php $s = $stats[$element->id] ?? ['n' => 0]; @endphp
                <tr class="row" tabindex="0">
                    <td class="l" data-v="{{ $loop->index }}">{{ $element->nom_complet }}@if (! $semestre) <span class="muted">({{ $element->semestre }})</span>@endif</td>
                    <td data-v="{{ $s['n'] }}">{{ $s['n'] }}</td>
                    <td data-v="{{ $s['moyenne'] ?? -1 }}">{{ F::nombre($s['moyenne'] ?? null) }}</td>
                    <td data-v="{{ $s['mediane'] ?? -1 }}">{{ F::nombre($s['mediane'] ?? null) }}</td>
                    <td data-v="{{ $s['min'] ?? -1 }}">{{ F::nombre($s['min'] ?? null) }}</td>
                    <td data-v="{{ $s['max'] ?? -1 }}">{{ F::nombre($s['max'] ?? null) }}</td>
                    <td data-v="{{ $s['ecart_type'] ?? -1 }}">{{ F::nombre($s['ecart_type'] ?? null) }}</td>
                    <td data-v="{{ $s['reussite'] ?? -1 }}">{{ F::pourcent($s['reussite'] ?? null) }}</td>
                    <td>@include('partials.repartition', ['s' => $s, 'note' => null])</td>
                    @if ($niveau === 'ue')
                        @php $nb = count($compo['matieresParUe'][$element->id] ?? []); @endphp
                        <td class="l">@if ($nb)<a class="lien" href="{{ request()->fullUrlWithQuery(['niveau' => 'matiere', 'ue' => $element->id]) }}">{{ $nb }} matières →</a>@else<span class="muted">—</span>@endif</td>
                    @elseif ($ue && $niveau === 'matiere')
                        <td data-v="{{ $coefs[$element->id]['coef'] }}">{{ F::nombre($coefs[$element->id]['coef']) }} <span class="muted">· {{ F::pourcent($coefs[$element->id]['poids']) }}</span></td>
                    @else
                        <td class="l">@include('partials.ues', ['liens' => $compo['uesParMatiere'][$niveau === 'matiere' ? $element->id : $element->parent_id] ?? []])</td>
                    @endif
                </tr>
                @if ($s['n'])
                    @include('partials.detail', ['s' => $s, 'note' => null, 'colonnes' => 10])
                @endif
            @empty
                <tr><td colspan="10" class="l empty">Aucune note pour ces filtres pour l'instant.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

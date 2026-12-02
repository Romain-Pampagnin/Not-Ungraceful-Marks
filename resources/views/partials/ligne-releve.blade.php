@use('App\Support\Format', 'F')
@use('App\Services\Stats\Statistiques')
@php
    $s = $stats[$element->id] ?? ['n' => 0];
    $note = $notes->get($element->id);
    $v = $note?->valeur;
    $ecart = $v !== null && $s['n'] ? $v - $s['moyenne'] : null;
    $dessous = $v !== null ? Statistiques::partEnDessous($s, $v) : null;
    $libelle = $titre ?? ($classe === 'ev'
        ? $element->libelle.($element->coefficient !== null ? ' (coeff. '.F::nombre($element->coefficient, 3).')' : '')
        : $element->nom_complet);
@endphp
<tr class="row {{ $classe }}" tabindex="0">
    <td class="l">{{ $libelle }}@if (! empty($sous))<small class="sous">{{ $sous }}</small>@endif
        @include('partials.ues', ['liens' => $liens ?? []])</td>
    <td class="k">
        @if ($v !== null)
            <strong>{{ F::nombre($v, 3) }}</strong>
            @if ($note->statut !== 'note')<small>{{ F::statut($note->statut) }}</small>@endif
        @else
            <span class="muted">{{ F::statut($note?->statut ?? 'vide') ?: '—' }}</span>
        @endif
    </td>
    <td>{{ $note?->rang ? $note->rang.($note->effectif ? ' / '.$note->effectif : '') : '—' }}</td>
    <td>{{ F::nombre($s['moyenne'] ?? null) }}</td>
    <td>{{ F::nombre($s['mediane'] ?? null) }}</td>
    <td class="{{ $ecart === null ? '' : ($ecart >= 0 ? 'pos' : 'neg') }}">{{ F::ecart($ecart) }}</td>
    <td>{{ F::pourcent($dessous) }}</td>
    <td>@include('partials.repartition', ['s' => $s, 'note' => $v])</td>
</tr>
@if ($s['n'])
    @include('partials.detail', ['s' => $s, 'note' => $v, 'colonnes' => 8])
@endif

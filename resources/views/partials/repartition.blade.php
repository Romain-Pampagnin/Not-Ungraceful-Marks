@use('App\Support\Format', 'F')
@if (($s['n'] ?? 0) > 0)
    @php
        // Moitié centrale (Q1–Q3) coupée à 10 : bleu en dessous, orange au-dessus
        $q1 = $s['q1']; $q3 = max($s['q3'], $s['q1'] + 0.16);
        $sous = $q1 < 10 ? [$q1, min($q3, 10)] : null;
        $sur = $q3 > 10 ? [max($q1, 10), $q3] : null;
    @endphp
    <div class="rb" aria-hidden="true">
        <i class="ten"></i>
        <i class="wh" style="left:{{ F::surVingt($s['min']) }}%;width:{{ F::surVingt($s['max'] - $s['min']) }}%"></i>
        @if ($sous)<i class="bx lo{{ $sur ? ' coupe' : '' }}" style="left:{{ F::surVingt($sous[0]) }}%;width:{{ F::surVingt($sous[1] - $sous[0]) }}%"></i>@endif
        @if ($sur)<i class="bx hi{{ $sous ? ' coupe' : '' }}" style="left:{{ F::surVingt($sur[0]) }}%;width:{{ F::surVingt($sur[1] - $sur[0]) }}%"></i>@endif
        <i class="md" style="left:{{ F::surVingt($s['mediane']) }}%"></i>
        @isset($note)<b style="left:{{ F::surVingt($note) }}%"></b>@endisset
    </div>
@else
    <span class="muted">—</span>
@endif

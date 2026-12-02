@use('App\Support\Format', 'F')
<tr class="det" hidden>
    <td colspan="{{ $colonnes }}">
        <div class="detail">
            <dl>
                <dt>Notes</dt><dd>{{ $s['n'] }}</dd>
                <dt>Moyenne</dt><dd>{{ F::nombre($s['moyenne']) }}</dd>
                <dt>Médiane</dt><dd>{{ F::nombre($s['mediane']) }}</dd>
                <dt>1er quartile</dt><dd>{{ F::nombre($s['q1']) }}</dd>
                <dt>3e quartile</dt><dd>{{ F::nombre($s['q3']) }}</dd>
                <dt>Min / max</dt><dd>{{ F::nombre($s['min']) }} / {{ F::nombre($s['max']) }}</dd>
                <dt>Écart-type</dt><dd>{{ F::nombre($s['ecart_type']) }}</dd>
                <dt>≥ 10/20</dt><dd>{{ F::pourcent($s['reussite']) }}</dd>
            </dl>
            <div class="fig">
                <svg role="img" aria-label="Répartition des notes par tranche d'un point"
                     data-valeurs="{{ json_encode($s['valeurs']) }}"
                     @isset($note) data-note="{{ $note }}" @endisset></svg>
            </div>
        </div>
    </td>
</tr>

@use('App\Support\Format', 'F')
{{-- Étiquettes « UE 3.1 ×12 » : où compte une matière, avec son coefficient --}}
@if (! empty($liens))
    <span class="chips">
        @foreach ($liens as $lien)
            <span class="chip" title="coefficient {{ F::nombre($lien['coef']) }} sur {{ F::nombre($lien['coef'] / max($lien['poids'], 1e-9)) }}, soit {{ F::pourcent($lien['poids']) }} de l'UE">{{ $lien['element']->code }} <b>×{{ F::nombre($lien['coef']) }}</b></span>
        @endforeach
    </span>
@endif

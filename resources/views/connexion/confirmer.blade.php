@extends('layouts.app')

@section('titre', 'Connexion')

@section('contenu')
    <div class="connexion">
        @if ($valide)
            <h2>Presque fini</h2>
            <p>Cliquez sur le bouton pour vous connecter dans ce navigateur.</p>
            <form method="post" action="{{ route('connexion.valider', $jeton) }}">
                @csrf
                <button type="submit">Me connecter</button>
            </form>
        @else
            <h2>Lien expiré ou déjà utilisé</h2>
            <p>Chaque lien ne sert qu'une fois et n'est valable que {{ config('acces.lien_minutes') }} minutes.</p>
            <p><a class="lien" href="{{ route('connexion') }}">Demander un nouveau lien</a></p>
        @endif
    </div>
@endsection

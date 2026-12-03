@extends('layouts.app')

@section('titre', 'Connexion')

@section('contenu')
    <div class="connexion">
        @if (session('envoye'))
            <h2>Vérifiez votre boîte mail</h2>
            <p>Un lien de connexion vient d'être envoyé à <b>{{ session('envoye') }}</b>.
                Il est valable {{ config('acces.lien_minutes') }} minutes et ne sert qu'une fois.</p>
            <p class="aide">Rien reçu ? Regardez dans les indésirables, ou
                <a class="lien" href="{{ route('connexion') }}">demandez un nouveau lien</a>.</p>
        @else
            <h2>Connexion</h2>
            <p>Ce site est réservé aux étudiants. Saisissez votre adresse universitaire :
                vous recevrez un lien pour vous connecter, sans mot de passe.</p>
            <form method="post" action="{{ route('connexion') }}" class="who">
                @csrf
                <label class="f">Adresse e-mail
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="email">
                </label>
                <button type="submit">Recevoir le lien</button>
            </form>
            @error('email')<p class="msg">{{ $message }}</p>@enderror
            <p class="aide note-email">Votre adresse sert à vous envoyer le lien et à garder votre session ouverte : aucun compte n'est créé. Elle n'est conservée que si vous activez les alertes de nouvelles notes.</p>
        @endif
    </div>
@endsection

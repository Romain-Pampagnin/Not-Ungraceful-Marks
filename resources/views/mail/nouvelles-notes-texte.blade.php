Bonjour,

{{ count($notes) === 1 ? 'Une nouvelle note vient' : 'De nouvelles notes viennent' }} d'être publiée{{ count($notes) === 1 ? '' : 's' }} pour la promo :

@foreach ($notes as $note)
- {{ $note }}
@endforeach

Voir mon relevé : {{ $url }}

Vous recevez ce message car vous avez activé les alertes dans l'onglet « Mon relevé ».
Décochez la case pour ne plus les recevoir.

<?php

/*
| Accès au site : connexion par lien envoyé par e-mail.
*/
return [
    // Domaines d'adresse autorisés (séparés par des virgules dans .env)
    'domaines' => array_filter(array_map('trim', explode(',', env('ACCES_DOMAINES', 'etu.unistra.fr')))),

    // Si renseignée, seules ces adresses peuvent se connecter (séparées par des virgules).
    // Vide : toute adresse des domaines ci-dessus est acceptée.
    'adresses' => array_values(array_filter(array_map(
        fn ($a) => mb_strtolower(trim($a)),
        explode(',', (string) env('ACCES_ADRESSES', ''))
    ))),

    // Durée de validité d'un lien de connexion, en minutes (un lien ne sert qu'une fois)
    'lien_minutes' => (int) env('ACCES_LIEN_MINUTES', 30),

    // Nombre de liens qu'une même adresse peut recevoir par tranche de 10 minutes
    'liens_par_adresse' => 3,
];

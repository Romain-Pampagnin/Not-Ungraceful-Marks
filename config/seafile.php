<?php

return [
    /*
    | Deux façons d'accéder au dossier :
    |  - "share_link" : lien de partage public https://seafile.exemple.fr/d/<jeton>/
    |  - "repo"       : bibliothèque accessible avec un compte (jeton d'API)
    */
    'mode' => env('SEAFILE_MODE', 'share_link'),

    'url' => rtrim(env('SEAFILE_URL', 'https://seafile.exemple.fr'), '/'),

    // Mode share_link : la partie <jeton> du lien /d/<jeton>/
    'share_token' => env('SEAFILE_SHARE_TOKEN'),

    // Mode repo : identifiant de la bibliothèque + jeton d'API du compte
    // (jeton obtenu une fois via POST /api2/auth-token/ avec identifiant et mot de passe)
    'repo_id' => env('SEAFILE_REPO_ID'),
    'api_token' => env('SEAFILE_API_TOKEN'),

    // Sous-dossier contenant les PDF ("/" pour la racine du partage)
    'path' => env('SEAFILE_PATH', '/'),

    'timeout' => (int) env('SEAFILE_TIMEOUT', 30),

    // Fréquence de synchronisation automatique (syntaxe cron)
    'cron' => env('SEAFILE_SYNC_CRON', '*/15 * * * *'),

    // Fuseau dans lequel l'expression cron est lue (heure de Paris, été comme hiver)
    'timezone' => env('SEAFILE_SYNC_TIMEZONE', 'Europe/Paris'),

    // Binaire pdftotext (paquet poppler-utils)
    'pdftotext' => env('PDFTOTEXT_BIN', 'pdftotext'),
];

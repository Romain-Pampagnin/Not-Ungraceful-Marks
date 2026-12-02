# Relevés de référence (non publiés)

Ce dossier accueille de vrais relevés pour tester le lecteur PDF. Ils contiennent
des données personnelles : seul ce fichier est suivi par git (cf. `.gitignore`).

1. Exporter un relevé : `pdftotext -bbox A123456.pdf tests/Fixtures/A123456.bbox.html`
2. Décrire ce qu'on doit y lire dans `tests/Fixtures/attendus.php` :

```php
<?php
return [
    'A123456' => [
        'meta' => ['anonymat' => 'A123456', 'annee' => '2026/2027', 'semestre' => 'S3'],
        'nb_lignes' => 38,
        'lignes' => [
            ['S31', 'CC2', ['type' => 'evaluation', 'coefficient' => 0.65, 'note' => 12.5]],
        ],
        // 'sans_note' => true,  // pour un relevé encore vide
    ],
];
```

3. `php artisan test` : sans ces fichiers, le test du lecteur est simplement ignoré.

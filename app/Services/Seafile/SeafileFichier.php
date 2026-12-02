<?php

namespace App\Services\Seafile;

/** Un fichier vu dans le dossier Seafile. */
final class SeafileFichier
{
    public function __construct(
        public readonly string $chemin,     // /A000000.pdf
        public readonly string $nom,        // A000000.pdf
        public readonly string $empreinte,  // change quand le contenu change
    ) {}

    /** Numéro d'anonymat = nom du fichier sans extension. */
    public function anonymat(): string
    {
        return pathinfo($this->nom, PATHINFO_FILENAME);
    }
}

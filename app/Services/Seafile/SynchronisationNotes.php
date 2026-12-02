<?php

namespace App\Services\Seafile;

use App\Models\Releve;
use App\Models\Synchronisation;
use App\Services\Bulletin\BulletinImporter;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Compare le dossier Seafile à la base et réimporte les PDF nouveaux ou modifiés.
 */
class SynchronisationNotes
{
    public function __construct(
        private SeafileClient $seafile,
        private BulletinImporter $importer,
    ) {}

    /**
     * @param  callable(string): void|null  $journal  pour afficher la progression (commande artisan)
     */
    public function executer(bool $forcer = false, ?callable $journal = null): Synchronisation
    {
        $journal ??= fn () => null;
        $sync = Synchronisation::create(['debut' => now()]);
        $erreurs = [];
        $importes = $inchanges = 0;

        try {
            $fichiers = $this->seafile->listerPdf();
        } catch (Throwable $e) {
            Log::error('Seafile injoignable', ['exception' => $e]);
            $sync->update(['fin' => now(), 'statut' => 'echec', 'erreurs' => ['Seafile : '.$e->getMessage()]]);

            return $sync;
        }

        // Empreintes déjà connues, indexées par chemin Seafile
        $connues = Releve::pluck('empreinte', 'fichier');

        foreach ($fichiers as $fichier) {
            if (! $forcer && ($connues[$fichier->chemin] ?? null) === $fichier->empreinte) {
                $inchanges++;

                continue;
            }

            $temp = tempnam(sys_get_temp_dir(), 'releve_');
            try {
                $this->seafile->telecharger($fichier, $temp);
                $this->importer->importer($temp, $fichier->chemin, $fichier->empreinte);
                $importes++;
                $journal("importé  {$fichier->nom}");
            } catch (Throwable $e) {
                $erreurs[] = "{$fichier->nom} : {$e->getMessage()}";
                $journal("ERREUR   {$fichier->nom} : {$e->getMessage()}");
                Log::warning('Import de relevé impossible', ['fichier' => $fichier->chemin, 'exception' => $e]);
            } finally {
                @unlink($temp);
            }
        }

        $sync->update([
            'fin' => now(),
            'statut' => $erreurs ? 'partiel' : 'ok',
            'fichiers_vus' => count($fichiers),
            'importes' => $importes,
            'inchanges' => $inchanges,
            'erreurs' => $erreurs ?: null,
        ]);

        return $sync;
    }
}

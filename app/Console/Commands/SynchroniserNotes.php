<?php

namespace App\Console\Commands;

use App\Services\Annonces\AnnonceNotes;
use App\Services\Seafile\SynchronisationNotes;
use Illuminate\Console\Command;

class SynchroniserNotes extends Command
{
    protected $signature = 'notes:sync {--force : Réimporter tous les PDF, même inchangés}';

    protected $description = 'Récupère les relevés PDF sur Seafile et met à jour la base de notes';

    public function handle(SynchronisationNotes $synchro, AnnonceNotes $annonces): int
    {
        $this->info('Synchronisation avec Seafile…');

        $sync = $synchro->executer(
            forcer: (bool) $this->option('force'),
            journal: fn (string $ligne) => $this->line('  '.$ligne),
        );

        $this->table(
            ['Statut', 'PDF vus', 'Importés', 'Inchangés', 'Erreurs'],
            [[$sync->statut, $sync->fichiers_vus, $sync->importes, $sync->inchanges, count($sync->erreurs ?? [])]],
        );

        foreach ($sync->erreurs ?? [] as $erreur) {
            $this->error($erreur);
        }

        // Nouvelles notes publiées pour la promo : e-mail aux abonnés
        if ($sync->statut !== 'echec') {
            $annonces->verifier(fn (string $ligne) => $this->line('  '.$ligne));
        }

        return $sync->statut === 'echec' ? self::FAILURE : self::SUCCESS;
    }
}

<?php

use Illuminate\Support\Facades\Schedule;

// Synchronisation automatique avec Seafile (fréquence : SEAFILE_SYNC_CRON, fuseau : SEAFILE_SYNC_TIMEZONE).
// Nécessite la tâche cron système : * * * * * cd /chemin/du/projet && php artisan schedule:run
Schedule::command('notes:sync')
    ->cron(config('seafile.cron'))
    ->timezone(config('seafile.timezone'))
    ->withoutOverlapping();

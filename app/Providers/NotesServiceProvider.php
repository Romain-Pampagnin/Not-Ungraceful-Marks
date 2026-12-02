<?php

namespace App\Providers;

use App\Models\Releve;
use App\Models\Synchronisation;
use App\Services\Bulletin\BulletinParser;
use App\Services\Seafile\SeafileClient;
use App\Services\Stats\CompositionUe;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class NotesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SeafileClient::class, fn () => new SeafileClient(config('seafile')));
        $this->app->singleton(BulletinParser::class, fn () => new BulletinParser(config('seafile.pdftotext')));
        $this->app->singleton(CompositionUe::class, fn () => new CompositionUe(config('ue', [])));
    }

    public function boot(): void
    {
        // Bandeau commun : nombre de relevés et date de dernière mise à jour
        View::composer('layouts.app', function ($view) {
            $view->with([
                'nbReleves' => Releve::count(),
                'derniereSync' => Synchronisation::derniere(),
                'etudiant' => session('etudiant'),
            ]);
        });
    }
}

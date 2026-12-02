<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Synchronisation extends Model
{
    protected $fillable = ['debut', 'fin', 'statut', 'fichiers_vus', 'importes', 'inchanges', 'erreurs'];

    protected function casts(): array
    {
        return ['debut' => 'datetime', 'fin' => 'datetime', 'erreurs' => 'array'];
    }

    /** Dernière synchronisation terminée (sert aussi de clé de cache). */
    public static function derniere(): ?self
    {
        return static::whereNotNull('fin')->latest('id')->first();
    }
}

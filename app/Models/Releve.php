<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Releve extends Model
{
    protected $fillable = ['etudiant_id', 'annee', 'semestre', 'parcours', 'fichier', 'empreinte', 'importe_le'];

    protected function casts(): array
    {
        return ['importe_le' => 'datetime'];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}

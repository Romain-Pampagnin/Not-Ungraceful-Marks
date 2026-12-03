<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Element extends Model
{
    public const UE = 'ue';

    public const MATIERE = 'matiere';

    public const SOUS_MOYENNE = 'sous_moyenne';

    public const EVALUATION = 'evaluation';

    protected $fillable = ['annee', 'semestre', 'cle', 'type', 'code', 'libelle', 'parent_id', 'coefficient', 'ordre'];

    protected function casts(): array
    {
        return ['coefficient' => 'float', 'annoncee_le' => 'datetime'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('ordre');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /** Libellé lisible : « D31 · SQL… », « D31 · Contrôle final », « UE 3.2 ». */
    public function getNomCompletAttribute(): string
    {
        return match ($this->type) {
            self::UE => $this->code,
            default => $this->code.' · '.$this->libelle,
        };
    }
}

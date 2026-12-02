<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    protected $fillable = ['releve_id', 'element_id', 'valeur', 'statut', 'rang', 'effectif'];

    protected function casts(): array
    {
        return ['valeur' => 'float'];
    }

    public function releve(): BelongsTo
    {
        return $this->belongsTo(Releve::class);
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(Element::class);
    }
}

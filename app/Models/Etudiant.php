<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Etudiant extends Model
{
    protected $fillable = ['anonymat'];

    public function releves(): HasMany
    {
        return $this->hasMany(Releve::class);
    }
}

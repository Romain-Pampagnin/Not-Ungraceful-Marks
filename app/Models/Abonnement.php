<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une adresse qui reçoit un e-mail quand une nouvelle note est publiée. */
class Abonnement extends Model
{
    protected $fillable = ['email'];
}

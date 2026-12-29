<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Conversa extends Model
{
    use HasUuids;

    protected $fillable = ['data', 'horario'];
}

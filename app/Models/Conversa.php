<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Conversa extends Model
{
    use HasUuids;

    protected $fillable = ['data', 'horario'];

    protected function horario(): Attribute
    {
        return Attribute::make(
            get: fn(?string $valor) => $valor === null ? null : substr($valor, 0, 5),
        );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluacionPiloto extends Model
{
    protected $table = 'evaluaciones_piloto';

    protected $fillable = ['user_id', 'grupo', 'respuestas_sus', 'puntaje_sus', 'utilidad_percibida', 'comentarios'];

    protected function casts(): array
    {
        return ['respuestas_sus' => 'array'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Variables protegidas: solo para auditar equidad. Nunca van al modelo ni al LLM. */
class AlumnoDatoSensible extends Model
{
    protected $table = 'alumnos_datos_sensibles';

    protected $fillable = ['alumno_id', 'genero', 'fecha_nacimiento', 'estado_civil', 'foraneo', 'escolaridad_padres'];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date', 'foraneo' => 'boolean'];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }
}

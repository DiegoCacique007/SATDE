<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroAcademico extends Model
{
    protected $table = 'registros_academicos';

    protected $fillable = [
        'alumno_id', 'corte_id', 'importacion_id', 'promedio_general', 'materias_inscritas',
        'materias_aprobadas', 'materias_reprobadas', 'creditos_aprobados', 'asistencia_pct',
        'asesorias_horas', 'accesos_plataforma', 'adeudo_colegiatura', 'meses_adeudo', 'beca',
        'trabaja_horas_semana', 'estado_final',
    ];

    protected function casts(): array
    {
        return ['adeudo_colegiatura' => 'boolean', 'beca' => 'boolean', 'promedio_general' => 'decimal:2'];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }
}

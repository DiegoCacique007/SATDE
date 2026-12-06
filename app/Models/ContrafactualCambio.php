<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContrafactualCambio extends Model
{
    protected $table = 'contrafactual_cambios';

    protected $fillable = ['contrafactual_id', 'variable', 'valor_actual', 'valor_propuesto'];

    public const ETIQUETAS = [
        'promedio_general' => 'Promedio general',
        'materias_aprobadas' => 'Materias aprobadas',
        'materias_reprobadas' => 'Materias reprobadas',
        'asistencia_pct' => 'Asistencia (%)',
        'asesorias_horas' => 'Asesorías (h/semana)',
        'adeudo_colegiatura' => 'Adeudo de colegiatura',
        'beca' => 'Beca',
    ];

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->variable] ?? $this->variable;
    }

    public function contrafactual(): BelongsTo
    {
        return $this->belongsTo(Contrafactual::class);
    }

}

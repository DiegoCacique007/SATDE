<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Riesgo de un alumno en un corte. Nunca se modifica (lo impide un disparador). */
class Prediccion extends Model
{
    protected $table = 'predicciones';

    protected $fillable = ['alumno_id', 'corte_id', 'registro_academico_id', 'modelo_ia_id', 'ejecucion_modelo_id', 'probabilidad', 'nivel', 'valor_base'];

    protected function casts(): array
    {
        return ['probabilidad' => 'float', 'valor_base' => 'float'];
    }

    public static function nivelPara(float $probabilidad): string
    {
        return match (true) {
            $probabilidad >= (float) Configuracion::valor('umbral_alto', 0.70) => 'alto',
            $probabilidad >= (float) Configuracion::valor('umbral_medio', 0.40) => 'medio',
            default => 'bajo',
        };
    }

    public function porcentaje(): int
    {
        return (int) round($this->probabilidad * 100);
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }

    public function registro(): BelongsTo
    {
        return $this->belongsTo(RegistroAcademico::class, 'registro_academico_id');
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloIa::class, 'modelo_ia_id');
    }

    public function factores(): HasMany
    {
        return $this->hasMany(FactorShap::class)->orderBy('orden');
    }

    public function contrafactuales(): HasMany
    {
        return $this->hasMany(Contrafactual::class);
    }

    public function planes(): HasMany
    {
        return $this->hasMany(PlanIntervencion::class);
    }
}

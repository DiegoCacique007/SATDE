<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Corte extends Model
{
    protected $table = 'cortes';

    protected $fillable = ['periodo_id', 'numero', 'fecha_corte', 'es_actual'];

    protected function casts(): array
    {
        return ['fecha_corte' => 'date', 'es_actual' => 'boolean'];
    }

    public static function actual(): ?self
    {
        return static::with('periodo')->where('es_actual', true)->first();
    }

    public function nombre(): string
    {
        return $this->numero === 0 ? 'Inscripción' : "Corte {$this->numero}";
    }

    public function etiqueta(): string
    {
        return "Periodo {$this->periodo->nombre} · {$this->nombre()}";
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RegistroAcademico::class);
    }

    public function predicciones(): HasMany
    {
        return $this->hasMany(Prediccion::class);
    }
}

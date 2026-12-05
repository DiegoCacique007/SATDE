<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanIntervencion extends Model
{
    protected $table = 'planes_intervencion';

    protected $fillable = ['prediccion_id', 'tutor_id', 'estado', 'modelo_llm', 'hash_prompt', 'tiempo_respuesta_ms', 'notas_tutor', 'decidido_en'];

    protected function casts(): array
    {
        return ['decidido_en' => 'datetime'];
    }

    public function prediccion(): BelongsTo
    {
        return $this->belongsTo(Prediccion::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function recomendaciones(): HasMany
    {
        return $this->hasMany(Recomendacion::class)->orderBy('orden');
    }
}

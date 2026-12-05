<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EjecucionModelo extends Model
{
    protected $table = 'ejecuciones_modelo';

    protected $fillable = ['modelo_ia_id', 'corte_id', 'user_id', 'estado', 'alumnos_procesados', 'iniciada_en', 'terminada_en', 'mensaje_error'];

    protected function casts(): array
    {
        return ['iniciada_en' => 'datetime', 'terminada_en' => 'datetime'];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloIa::class, 'modelo_ia_id');
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }
}

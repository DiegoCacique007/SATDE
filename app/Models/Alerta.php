<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    protected $table = 'alertas';

    protected $fillable = ['prediccion_id', 'prediccion_anterior_id', 'tutor_id', 'tipo', 'motivo', 'vista_en'];

    protected function casts(): array
    {
        return ['vista_en' => 'datetime'];
    }

    public function prediccion(): BelongsTo
    {
        return $this->belongsTo(Prediccion::class);
    }

    public function prediccionAnterior(): BelongsTo
    {
        return $this->belongsTo(Prediccion::class, 'prediccion_anterior_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }
}

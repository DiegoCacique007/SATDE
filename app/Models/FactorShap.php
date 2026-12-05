<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactorShap extends Model
{
    protected $table = 'factores_shap';

    protected $fillable = ['prediccion_id', 'variable', 'etiqueta', 'valor', 'impacto', 'orden'];

    protected function casts(): array
    {
        return ['impacto' => 'float'];
    }

    public function aumentaRiesgo(): bool
    {
        return $this->impacto > 0;
    }

    public function prediccion(): BelongsTo
    {
        return $this->belongsTo(Prediccion::class);
    }
}

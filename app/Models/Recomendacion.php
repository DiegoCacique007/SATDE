<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recomendacion extends Model
{
    protected $table = 'recomendaciones';

    protected $fillable = ['plan_intervencion_id', 'orden', 'titulo', 'detalle', 'plazo', 'tipo_fuente', 'factor_shap_id', 'contrafactual_id', 'calificacion_tutor'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanIntervencion::class, 'plan_intervencion_id');
    }

    public function factor(): BelongsTo
    {
        return $this->belongsTo(FactorShap::class, 'factor_shap_id');
    }

    public function contrafactual(): BelongsTo
    {
        return $this->belongsTo(Contrafactual::class);
    }
}

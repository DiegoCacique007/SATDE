<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contrafactual extends Model
{
    protected $table = 'contrafactuales';

    protected $fillable = ['prediccion_id', 'titulo', 'probabilidad_resultante', 'es_factible'];

    protected function casts(): array
    {
        return ['probabilidad_resultante' => 'float', 'es_factible' => 'boolean'];
    }

    public function cambios(): HasMany
    {
        return $this->hasMany(ContrafactualCambio::class);
    }

    public function prediccion(): BelongsTo
    {
        return $this->belongsTo(Prediccion::class);
    }
}

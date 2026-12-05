<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModeloIa extends Model
{
    protected $table = 'modelos_ia';

    protected $fillable = [
        'version', 'algoritmo', 'hiperparametros', 'f1', 'recall_abandono', 'auc',
        'registros_entrenamiento', 'archivo', 'hash_archivo', 'activo', 'entrenado_en',
    ];

    protected function casts(): array
    {
        return ['hiperparametros' => 'array', 'activo' => 'boolean', 'entrenado_en' => 'datetime'];
    }

    public static function activo(): ?self
    {
        return static::where('activo', true)->latest('id')->first();
    }

    public function ejecuciones(): HasMany
    {
        return $this->hasMany(EjecucionModelo::class);
    }
}

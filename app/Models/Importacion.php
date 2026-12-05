<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Importacion extends Model
{
    protected $table = 'importaciones';

    public const ESTADOS = [
        'validando' => 'Lista para confirmar',
        'con_errores' => 'Con errores',
        'importada' => 'Importada',
        'cancelada' => 'Cancelada',
    ];

    protected $fillable = ['user_id', 'corte_id', 'perfil_importacion_id', 'nombre_archivo', 'hash_archivo', 'tipo', 'estado', 'filas_validas', 'filas_error'];

    public function errores(): HasMany
    {
        return $this->hasMany(ErrorImportacion::class)->orderBy('fila');
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(PerfilImportacion::class, 'perfil_importacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

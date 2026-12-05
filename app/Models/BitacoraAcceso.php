<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Solo inserciones: un disparador impide modificar o borrar. */
class BitacoraAcceso extends Model
{
    protected $table = 'bitacora_accesos';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'alumno_id', 'accion', 'ip'];

    public static function registrar(string $accion, ?int $alumnoId = null): void
    {
        static::create([
            'user_id' => auth()->id(),
            'alumno_id' => $alumnoId,
            'accion' => $accion,
            'ip' => request()->ip(),
        ]);
    }
}

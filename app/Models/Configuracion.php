<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $fillable = ['clave', 'valor', 'descripcion'];

    protected function casts(): array
    {
        return ['valor' => 'json'];
    }

    /** Lee un parámetro (con caché de 10 minutos). */
    public static function valor(string $clave, mixed $porDefecto = null): mixed
    {
        return Cache::remember("config.$clave", 600, fn () => static::where('clave', $clave)->first()?->valor) ?? $porDefecto;
    }

    protected static function booted(): void
    {
        static::saved(fn (Configuracion $c) => Cache::forget("config.{$c->clave}"));
    }
}

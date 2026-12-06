<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Alumno extends Model
{
    use SoftDeletes;

    protected $table = 'alumnos';

    protected $fillable = [
        'matricula', 'nombre', 'carrera_id', 'semestre',
        'promedio_bachillerato', 'puntaje_admision', 'tipo_ingreso',
    ];

    protected function casts(): array
    {
        return ['promedio_bachillerato' => 'decimal:2'];
    }

    /** El código anónimo se genera solo y nunca cambia. */
    protected static function booted(): void
    {
        static::creating(function (Alumno $alumno) {
            do {
                $codigo = 'AN' . Str::upper(Str::random(6));
            } while (static::withTrashed()->where('codigo_anonimo', $codigo)->exists());
            $alumno->codigo_anonimo = $codigo;
        });
    }

    /** R13: alumnos que puede ver el usuario (tutor: asignados; coordinador: su carrera; admin: todos). */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        return match ($user->rol) {
            'admin' => $query,
            'coordinador' => $query->where('alumnos.carrera_id', $user->carrera_id),
            default => $query->whereHas('asignacionVigente', fn ($a) => $a->where('tutor_id', $user->id)),
        };
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function datosSensibles(): HasOne
    {
        return $this->hasOne(AlumnoDatoSensible::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionTutor::class);
    }

    public function asignacionVigente(): HasOne
    {
        // R4 garantiza que solo hay una asignación sin fecha_fin
        return $this->hasOne(AsignacionTutor::class)->whereNull('fecha_fin');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RegistroAcademico::class);
    }

    public function registroActual(): HasOne
    {
        return $this->hasOne(RegistroAcademico::class)->latestOfMany('corte_id');
    }

    public function predicciones(): HasMany
    {
        return $this->hasMany(Prediccion::class);
    }

    /** Predicción del corte más reciente; si ese corte tiene varias (de distintos modelos), la más nueva. */
    public function prediccionActual(): HasOne
    {
        return $this->hasOne(Prediccion::class)->latestOfMany(['corte_id', 'id']);
    }

    public function intervenciones(): HasMany
    {
        return $this->hasMany(Intervencion::class);
    }

    public function tutor(): ?User
    {
        return $this->asignacionVigente?->tutor;
    }

    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim($this->nombre));
        return mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
    }
}

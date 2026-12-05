<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLES = [
        'tutor' => 'Tutor',
        'coordinador' => 'Coordinador',
        'admin' => 'Administrador',
    ];

    protected $fillable = ['name', 'email', 'password', 'rol', 'carrera_id', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function nombreRol(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim($this->name));
        return mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
    }

    public function rutaInicio(): string
    {
        return $this->rol === 'tutor' ? route('alumnos.index') : route('dashboard');
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionTutor::class, 'tutor_id');
    }

    /** Alumnos con asignación vigente con este tutor. */
    public function tutorados(): BelongsToMany
    {
        return $this->belongsToMany(Alumno::class, 'asignaciones_tutor', 'tutor_id', 'alumno_id')
            ->wherePivotNull('fecha_fin');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class, 'tutor_id');
    }
}

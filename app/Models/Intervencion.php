<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intervencion extends Model
{
    protected $table = 'intervenciones';

    public const TIPOS = [
        'tutoria' => 'Tutoría individual',
        'asesoria' => 'Asesoría académica',
        'psicologia' => 'Psicología',
        'becas' => 'Becas y finanzas',
        'familia' => 'Contacto familiar',
        'otro' => 'Otro',
    ];

    protected $fillable = ['alumno_id', 'tutor_id', 'plan_intervencion_id', 'tipo', 'fecha', 'fecha_seguimiento', 'siguio_recomendacion', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_seguimiento' => 'date'];
    }

    public function nombreTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanIntervencion::class, 'plan_intervencion_id');
    }
}

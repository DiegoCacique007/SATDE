<?php

namespace App\Policies;

use App\Models\Alumno;
use App\Models\User;

/** R13: quién puede ver la ficha de un alumno. */
class AlumnoPolicy
{
    public function view(User $user, Alumno $alumno): bool
    {
        return match ($user->rol) {
            'admin' => true,
            'coordinador' => $user->carrera_id === $alumno->carrera_id,
            default => $alumno->asignacionVigente?->tutor_id === $user->id,
        };
    }
}

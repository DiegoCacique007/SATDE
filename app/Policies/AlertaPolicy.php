<?php

namespace App\Policies;

use App\Models\Alerta;
use App\Models\User;

/** Quién puede ver una alerta y quién puede marcarla como vista. */
class AlertaPolicy
{
    public function view(User $user, Alerta $alerta): bool
    {
        return match ($user->rol) {
            'admin' => true,
            'coordinador' => $alerta->prediccion?->alumno?->carrera_id === $user->carrera_id,
            default => $alerta->tutor_id === $user->id,
        };
    }

    /** Solo el tutor a quien va dirigida la marca como vista. */
    public function update(User $user, Alerta $alerta): bool
    {
        return $alerta->tutor_id === $user->id;
    }
}

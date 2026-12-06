<?php

namespace App\Policies;

use App\Models\Intervencion;
use App\Models\User;

/** Una intervención solo la edita o elimina quien la registró (o un administrador). */
class IntervencionPolicy
{
    public function update(User $user, Intervencion $intervencion): bool
    {
        return $user->rol === 'admin' || $intervencion->tutor_id === $user->id;
    }

    public function delete(User $user, Intervencion $intervencion): bool
    {
        return $this->update($user, $intervencion);
    }
}

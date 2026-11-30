<?php

namespace App\Policies;

use App\Models\Observacion;
use App\Models\User;

/** Editar: coordinador/a (Gate::before) y responsable. Docente y estudiante solo consultan (D-03). */
class ObservacionPolicy
{
    public function update(User $user, Observacion $observacion): bool
    {
        return $user->puedeRegistrar();
    }
}

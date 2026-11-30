<?php

namespace App\Policies;

use App\Models\Aplicacion;
use App\Models\User;

/** Editar: coordinador/a (Gate::before) y responsable. Docente y estudiante solo consultan (D-03). */
class AplicacionPolicy
{
    public function update(User $user, Aplicacion $aplicacion): bool
    {
        return $user->puedeRegistrar();
    }
}

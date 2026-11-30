<?php

namespace App\Policies;

use App\Models\EventoFitosanitario;
use App\Models\User;

/** Editar: coordinador/a (Gate::before) y responsable. Docente y estudiante solo consultan (D-03). */
class EventoFitosanitarioPolicy
{
    public function update(User $user, EventoFitosanitario $evento): bool
    {
        return $user->puedeRegistrar();
    }
}

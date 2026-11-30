<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventoRequest;
use App\Models\EventoFitosanitario;
use App\Models\PlagaEnfermedad;
use App\Models\Plantacion;

/** Eventos fitosanitarios (aparición de plagas o enfermedades). Registro: coordinador/a y responsable. */
class EventoController extends Controller
{
    public function create(Plantacion $plantacion)
    {
        return view('eventos.form', ['p' => $plantacion, 'evento' => new EventoFitosanitario(['nivel_afectacion' => 'bajo'])] + $this->opciones());
    }

    public function store(EventoRequest $request, Plantacion $plantacion)
    {
        $plantacion->eventos()->create($request->validated() + ['registrado_por' => $request->user()->id]);

        return redirect()->to(route('plantaciones.show', $plantacion).'#sanidad')->with('ok', 'Evento fitosanitario registrado.');
    }

    public function edit(EventoFitosanitario $evento)
    {
        return view('eventos.form', ['p' => $evento->plantacion, 'evento' => $evento] + $this->opciones($evento->plaga_enfermedad_id));
    }

    public function update(EventoRequest $request, EventoFitosanitario $evento)
    {
        $evento->update($request->validated());

        return redirect()->to(route('plantaciones.show', $evento->plantacion_id).'#sanidad')->with('ok', 'Evento actualizado.');
    }

    private function opciones(?int $actual = null): array
    {
        return ['plagas' => PlagaEnfermedad::where('activo', true)->orWhere('id', $actual)->orderBy('nombre')->get()
            ->mapWithKeys(fn ($pl) => [$pl->id => $pl->nombre.' ('.$pl->tipo.')'])];
    }
}

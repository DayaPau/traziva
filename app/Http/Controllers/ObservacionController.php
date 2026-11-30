<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObservacionRequest;
use App\Models\Observacion;
use App\Models\Plantacion;

/** Observaciones etiquetadas de una plantación (acta 26-nov #4). Registro: coordinador/a y responsable. */
class ObservacionController extends Controller
{
    public function store(ObservacionRequest $request, Plantacion $plantacion)
    {
        $plantacion->observacionesEtiquetadas()->create($request->datos() + ['registrado_por' => $request->user()->id]);

        return redirect()->to(route('plantaciones.show', $plantacion).'#observaciones')->with('ok', 'Observación registrada.');
    }

    public function edit(Observacion $observacion)
    {
        return view('observaciones.edit', ['observacion' => $observacion->load('plantacion.cultivo', 'plantacion.nave')]);
    }

    public function update(ObservacionRequest $request, Observacion $observacion)
    {
        $observacion->update($request->datos());

        return redirect()->to(route('plantaciones.show', $observacion->plantacion_id).'#observaciones')->with('ok', 'Observación actualizada.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\AplicacionRequest;
use App\Models\Aplicacion;
use App\Models\PlagaEnfermedad;
use App\Models\Plantacion;
use App\Services\Sanidad\RegistroAplicaciones;

/** «Eventos fitosanitarios» en la interfaz (D-18): aplicación de uno o varios productos con dosis estructurada (fertilización o control). */
class AplicacionController extends Controller
{
    public function __construct(private RegistroAplicaciones $registro) {}

    public function create(Plantacion $plantacion)
    {
        $a = new Aplicacion(['objetivo' => 'fertilizacion']);

        return view('aplicaciones.form', ['p' => $plantacion, 'aplicacion' => $a] + $this->opciones($plantacion, $a));
    }

    public function store(AplicacionRequest $request, Plantacion $plantacion)
    {
        $this->registro->crear($plantacion, $request->validated(), $request->user()->id);

        return redirect()->to(route('plantaciones.show', $plantacion).'#sanidad')->with('ok', 'Evento fitosanitario registrado.');
    }

    public function edit(Aplicacion $aplicacion)
    {
        $aplicacion->load('detalles');

        return view('aplicaciones.form', ['p' => $aplicacion->plantacion, 'aplicacion' => $aplicacion] + $this->opciones($aplicacion->plantacion, $aplicacion));
    }

    public function update(AplicacionRequest $request, Aplicacion $aplicacion)
    {
        $this->registro->actualizar($aplicacion, $request->validated());

        return redirect()->to(route('plantaciones.show', $aplicacion->plantacion_id).'#sanidad')->with('ok', 'Evento fitosanitario actualizado.');
    }

    private function opciones(Plantacion $p, Aplicacion $a): array
    {
        return [
            'insumos' => AplicacionRequest::insumosDisponibles($a->exists ? $a : null),
            'plagas' => PlagaEnfermedad::where('activo', true)->orWhere('id', $a->plaga_enfermedad_id)->orderBy('nombre')->pluck('nombre', 'id'),
            'eventos' => $p->eventos()->with('plaga')->orderByDesc('fecha_evento')->get()->mapWithKeys(fn ($e) => [$e->id => $e->resumen]),
        ];
    }
}

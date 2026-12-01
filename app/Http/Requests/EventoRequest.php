<?php

namespace App\Http\Requests;

use App\Models\EventoFitosanitario;
use Illuminate\Validation\Rule;

/** Registrar o editar un evento fitosanitario: aparición de una plaga o enfermedad. */
class EventoRequest extends RegistroPlantacionRequest
{
    protected string $pestana = 'sanidad';
    protected string $parametroRegistro = 'evento';

    public function rules(): array
    {
        $actual = $this->registro()?->plaga_enfermedad_id;

        return [
            'plaga_enfermedad_id' => ['required', Rule::exists('plagas_enfermedades', 'id')->where(fn ($q) => $q->where('activo', true)->orWhere('id', $actual))],
            'fecha_evento' => $this->reglaFecha(),
            'nivel_afectacion' => ['required', Rule::in(array_keys(EventoFitosanitario::NIVELES))],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['plaga_enfermedad_id' => 'plaga o enfermedad', 'fecha_evento' => 'fecha', 'nivel_afectacion' => 'nivel de afectación', 'descripcion' => 'descripción'];
    }

    public function messages(): array
    {
        return $this->mensajesFecha('fecha_evento', 'el monitoreo');
    }
}

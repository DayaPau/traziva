<?php

namespace App\Http\Requests;

use App\Models\Observacion;
use Illuminate\Validation\Rule;

/**
 * Registrar o editar una observación etiquetada. El campo de fecha se llama «fecha_observacion»
 * en el formulario para no chocar con el de labores, que está en la misma página.
 */
class ObservacionRequest extends RegistroPlantacionRequest
{
    protected string $pestana = 'observaciones';
    protected string $parametroRegistro = 'observacion';

    public function rules(): array
    {
        return [
            'etiqueta' => ['required', Rule::in(array_keys(Observacion::ETIQUETAS))],
            'fecha_observacion' => $this->reglaFecha(),
            'texto' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['etiqueta' => 'etiqueta', 'fecha_observacion' => 'fecha', 'texto' => 'observación'];
    }

    public function messages(): array
    {
        return $this->mensajesFecha('fecha_observacion', 'la observación');
    }

    /** Datos con los nombres de columna de la tabla. */
    public function datos(): array
    {
        $d = $this->validated();

        return ['etiqueta' => $d['etiqueta'], 'fecha' => $d['fecha_observacion'], 'texto' => $d['texto']];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Plantacion;
use App\Models\TipoLabor;
use Illuminate\Validation\Rule;

/** Registrar o editar una labor cultural (coordinador/a y responsable). */
class LaborRequest extends RegistroPlantacionRequest
{
    protected string $pestana = 'labores';
    protected string $parametroRegistro = 'labor';

    public function rules(): array
    {
        return [
            'tipo_labor_id' => ['required', Rule::in(self::tiposPermitidos($this->plantacion(), $this->registro()?->tipo_labor_id)->modelKeys())],
            'fecha' => $this->reglaFecha(),
            'descripcion' => ['nullable', 'string', 'max:300'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['tipo_labor_id' => 'tipo de labor', 'fecha' => 'fecha', 'descripcion' => 'descripción'];
    }

    public function messages(): array
    {
        return ['tipo_labor_id.in' => 'Elige un tipo de labor activo para este cultivo.'] + $this->mensajesFecha('fecha', 'la labor');
    }

    /**
     * Tipos de labor que se ofrecen para una plantación: los activos asociados a su cultivo;
     * si el cultivo aún no tiene tipos asociados, todos los activos. Se conserva el actual al editar.
     */
    public static function tiposPermitidos(Plantacion $p, ?int $actual = null)
    {
        $delCultivo = TipoLabor::where('activo', true)->whereHas('cultivos', fn ($q) => $q->whereKey($p->cultivo_id));
        $base = $delCultivo->exists() ? $delCultivo : TipoLabor::where('activo', true);

        return $base->orWhere('id', $actual)->orderBy('nombre')->get();
    }
}

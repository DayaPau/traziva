<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Registrar o editar una cosecha. Todo se guarda en kilogramos (acta 26-nov #2): la persona
 * puede escribir en g, kg o lb y aquí se convierte a kg ANTES de validar.
 * La cantidad aprovechable NO se recibe: es una columna generada (cantidad − merma).
 */
class CosechaRequest extends RegistroPlantacionRequest
{
    /** Factor para pasar de cada unidad a kilogramos. */
    public const UNIDADES = ['kg' => 1.0, 'g' => 0.001, 'lb' => 0.45359237];

    protected string $pestana = 'cosechas';
    protected string $parametroRegistro = 'cosecha';

    public function rules(): array
    {
        $actual = $this->registro()?->categoria_calidad_id;

        return [
            'fecha_cosecha' => $this->reglaFecha(),
            'unidad' => ['nullable', Rule::in(array_keys(self::UNIDADES))],
            'cantidad_kg' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'merma_kg' => ['nullable', 'numeric', 'min:0', 'lte:cantidad_kg'],
            'categoria_calidad_id' => ['nullable', Rule::exists('categorias_calidad', 'id')->where(fn ($q) => $q->where('activo', true)->orWhere('id', $actual))],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['fecha_cosecha' => 'fecha de cosecha', 'cantidad_kg' => 'cantidad', 'merma_kg' => 'merma', 'categoria_calidad_id' => 'calidad'];
    }

    public function messages(): array
    {
        return ['merma_kg.lte' => 'La merma no puede ser mayor que la cantidad cosechada.'] + $this->mensajesFecha('fecha_cosecha', 'cosecha');
    }

    /** Convierte cantidad y merma a kg según la unidad elegida (por defecto kg). */
    protected function prepareForValidation(): void
    {
        $factor = self::UNIDADES[$this->input('unidad', 'kg')] ?? null;
        if ($factor === null || $factor === 1.0) {
            return;
        }
        foreach (['cantidad_kg', 'merma_kg'] as $campo) {
            if (is_numeric($this->input($campo))) {
                $this->merge([$campo => round((float) $this->input($campo) * $factor, 3)]);
            }
        }
    }

    /** Datos listos para guardar (merma vacía = 0; la unidad no se guarda: todo queda en kg). */
    public function datos(): array
    {
        return array_merge(
            ['merma_kg' => 0, 'categoria_calidad_id' => null, 'observaciones' => null],
            array_filter(collect($this->validated())->except('unidad')->all(), fn ($v) => $v !== null),
        );
    }
}

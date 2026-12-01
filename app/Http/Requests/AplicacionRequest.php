<?php

namespace App\Http\Requests;

use App\Models\Aplicacion;
use App\Models\AplicacionDetalle;
use App\Models\Insumo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Registrar o editar una aplicación con uno o varios productos, cada uno con dosis estructurada:
 * cantidad + unidad (g, ml, kg, L) + base (en X litros de mezcla, o por planta).
 */
class AplicacionRequest extends RegistroPlantacionRequest
{
    protected string $pestana = 'sanidad';
    protected string $parametroRegistro = 'aplicacion';

    public function rules(): array
    {
        $p = $this->plantacion();
        $actual = $this->registro();
        $insumosActuales = $actual?->detalles->pluck('insumo_id')->all() ?? [];

        return [
            'fecha_aplicacion' => $this->reglaFecha(),
            'objetivo' => ['required', Rule::in(array_keys(Aplicacion::OBJETIVOS))],
            'plaga_enfermedad_id' => ['nullable', 'required_if:objetivo,control_fitosanitario',
                Rule::exists('plagas_enfermedades', 'id')->where(fn ($q) => $q->where('activo', true)->orWhere('id', $actual?->plaga_enfermedad_id))],
            // Solo eventos de la MISMA plantación.
            'evento_fitosanitario_id' => ['nullable', Rule::exists('eventos_fitosanitarios', 'id')->where('plantacion_id', $p->id)],
            'observaciones' => ['nullable', 'string', 'max:2000'],

            'detalles' => ['required', 'array', 'min:1', 'max:10'],
            'detalles.*.insumo_id' => ['required', 'distinct',
                Rule::exists('insumos', 'id')->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $insumosActuales ?: [0]))],
            'detalles.*.dosis_cantidad' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'detalles.*.dosis_unidad' => ['required', Rule::in(array_keys(AplicacionDetalle::UNIDADES))],
            'detalles.*.base_tipo' => ['required', Rule::in(array_keys(AplicacionDetalle::BASES))],
            'detalles.*.base_valor' => ['nullable', 'required_if:detalles.*.base_tipo,por_volumen_mezcla', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fecha_aplicacion' => 'fecha', 'plaga_enfermedad_id' => 'plaga o enfermedad', 'evento_fitosanitario_id' => 'monitoreo de plaga',
            'detalles' => 'productos', 'detalles.*.insumo_id' => 'producto', 'detalles.*.dosis_cantidad' => 'dosis',
            'detalles.*.dosis_unidad' => 'unidad', 'detalles.*.base_tipo' => 'base de la dosis', 'detalles.*.base_valor' => 'litros de mezcla',
        ];
    }

    public function messages(): array
    {
        return [
            'plaga_enfermedad_id.required_if' => 'Indica la plaga o enfermedad que se controla.',
            'detalles.required' => 'Agrega al menos un producto aplicado.',
            'detalles.min' => 'Agrega al menos un producto aplicado.',
            'detalles.*.insumo_id.distinct' => 'El mismo producto está repetido en la aplicación.',
            'detalles.*.dosis_cantidad.gt' => 'La dosis debe ser mayor que 0.',
            'detalles.*.base_valor.required_if' => 'Indica en cuántos litros de mezcla va la dosis.',
            'evento_fitosanitario_id.exists' => 'El monitoreo elegido no pertenece a esta plantación.',
        ] + $this->mensajesFecha('fecha_aplicacion', 'el evento fitosanitario');
    }

    /** El evento ligado no puede ser posterior a la aplicación. */
    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty() || ! $this->filled('evento_fitosanitario_id')) {
                return;
            }
            $evento = $this->plantacion()->eventos()->find($this->input('evento_fitosanitario_id'));
            if ($evento && $evento->fecha_evento->gt($this->date('fecha_aplicacion'))) {
                $v->errors()->add('evento_fitosanitario_id', 'El monitoreo ligado es posterior a la fecha del evento fitosanitario.');
            }
        }];
    }

    /** Opciones de productos para el formulario: activos, más los que ya tiene la aplicación al editar. */
    public static function insumosDisponibles(?Aplicacion $a = null)
    {
        return Insumo::where('activo', true)
            ->orWhereIn('id', $a?->detalles->pluck('insumo_id')->all() ?: [0])
            ->orderBy('nombre')->get(['id', 'nombre', 'categoria']);
    }
}

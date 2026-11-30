<?php

namespace App\Http\Requests;

use App\Models\Plantacion;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de los formularios de registros de una plantación (labores, cosechas, eventos,
 * aplicaciones, observaciones). Resuelve la plantación tanto al crear (ruta con {plantacion})
 * como al editar (ruta con el registro), autoriza con la Policy y vuelve a la pestaña correcta.
 */
abstract class RegistroPlantacionRequest extends FormRequest
{
    /** Pestaña del detalle a la que se vuelve si hay errores (p. ej. «labores»). */
    protected string $pestana = 'resumen';

    /** Nombre del parámetro de ruta del registro al editar (p. ej. «labor»). */
    protected string $parametroRegistro = '';

    public function authorize(): bool
    {
        return $this->user()->can('registrar', $this->plantacion());
    }

    public function plantacion(): Plantacion
    {
        return $this->route('plantacion') ?? $this->registro()->plantacion;
    }

    /** El registro que se edita, o null al crear. */
    public function registro()
    {
        return $this->parametroRegistro ? $this->route($this->parametroRegistro) : null;
    }

    /** Fecha obligatoria, no futura y no anterior a la siembra (si se conoce). */
    protected function reglaFecha(): array
    {
        $siembra = $this->plantacion()->fecha_siembra;

        return array_filter(['required', 'date', 'before_or_equal:today', $siembra ? 'after_or_equal:'.$siembra->toDateString() : null]);
    }

    protected function mensajesFecha(string $campo, string $que): array
    {
        return [
            "$campo.before_or_equal" => "La fecha de $que no puede estar en el futuro.",
            "$campo.after_or_equal" => "La fecha de $que no puede ser anterior a la siembra (".$this->plantacion()->fecha_siembra?->format('d/m/Y').').',
        ];
    }

    /** Si hay errores al registrar desde el detalle, volver a la misma pestaña (y no a «Resumen»). */
    protected function getRedirectUrl(): string
    {
        $p = $this->route('plantacion');

        return $p ? route('plantaciones.show', $p).'#'.$this->pestana : parent::getRedirectUrl();
    }
}

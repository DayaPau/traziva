<?php

namespace App\Services\Sanidad;

use App\Models\Aplicacion;
use App\Models\Plantacion;
use Illuminate\Support\Facades\DB;

/**
 * Guarda una aplicación y sus productos en una sola transacción.
 * Al editar, los productos se reemplazan completos: cada alta y baja queda auditada
 * (AplicacionDetalle es auditable), así el historial muestra la dosis anterior y la nueva.
 */
class RegistroAplicaciones
{
    public function crear(Plantacion $p, array $datos, int $userId): Aplicacion
    {
        return DB::transaction(function () use ($p, $datos, $userId) {
            $a = $p->aplicaciones()->create($this->cabecera($datos) + ['registrado_por' => $userId]);
            $this->guardarDetalles($a, $datos['detalles']);

            return $a;
        });
    }

    public function actualizar(Aplicacion $a, array $datos): Aplicacion
    {
        return DB::transaction(function () use ($a, $datos) {
            $a->update($this->cabecera($datos));
            $a->detalles()->get()->each->delete(); // uno por uno para que cada baja se audite
            $this->guardarDetalles($a, $datos['detalles']);

            return $a;
        });
    }

    private function cabecera(array $d): array
    {
        return [
            'fecha_aplicacion' => $d['fecha_aplicacion'],
            'objetivo' => $d['objetivo'],
            // La plaga solo tiene sentido en un control fitosanitario.
            'plaga_enfermedad_id' => $d['objetivo'] === 'control_fitosanitario' ? ($d['plaga_enfermedad_id'] ?? null) : null,
            'evento_fitosanitario_id' => $d['evento_fitosanitario_id'] ?? null,
            'observaciones' => $d['observaciones'] ?? null,
        ];
    }

    private function guardarDetalles(Aplicacion $a, array $detalles): void
    {
        foreach (array_values($detalles) as $d) {
            $a->detalles()->create([
                'insumo_id' => $d['insumo_id'],
                'dosis_cantidad' => $d['dosis_cantidad'],
                'dosis_unidad' => $d['dosis_unidad'],
                'base_tipo' => $d['base_tipo'],
                'base_valor' => $d['base_tipo'] === 'por_volumen_mezcla' ? $d['base_valor'] : null,
            ]);
        }
    }
}

<?php

namespace App\Services\Plantaciones;

use App\Models\Auditoria;
use App\Models\CategoriaCalidad;
use App\Models\Insumo;
use App\Models\PlagaEnfermedad;
use App\Models\Plantacion;
use App\Models\TipoLabor;
use Illuminate\Support\Collection;

/**
 * Historial de una plantación: cambios auditados de la plantación y de todos sus registros,
 * incluidos los productos de cada aplicación (también los reemplazados al editar).
 */
class HistorialPlantacion
{
    public const ENTIDADES = [
        'plantaciones' => 'Plantación', 'labores_culturales' => 'Labor', 'aplicaciones' => 'Evento fitosanitario',
        'aplicacion_detalles' => 'Producto del evento', 'eventos_fitosanitarios' => 'Monitoreo de plaga', 'cosechas' => 'Cosecha',
        'observaciones' => 'Observación',
    ];

    /** Campos técnicos que no aportan al lector. */
    private const OCULTOS = ['id', 'plantacion_id', 'aplicacion_id', 'origen_hash', 'registrado_por', 'created_by', 'cantidad_aprovechable_kg'];

    /** @param array<string,int[]> $ids  ids actuales por tabla (labores, cosechas…) */
    public function obtener(Plantacion $p, array $ids, int $limite = 100): Collection
    {
        $ids = ['plantaciones' => [$p->id]] + $ids;
        $aplicaciones = $ids['aplicaciones'] ?? [];

        return Auditoria::with('user')
            ->where(function ($q) use ($ids, $aplicaciones) {
                foreach (array_filter($ids) as $entidad => $lista) {
                    $q->orWhere(fn ($w) => $w->where('entidad', $entidad)->whereIn('entidad_id', $lista));
                }
                if ($aplicaciones) {
                    // Productos de las aplicaciones, aunque ya se hayan reemplazado (se buscan por aplicacion_id).
                    $q->orWhere(fn ($w) => $w->where('entidad', 'aplicacion_detalles')
                        ->where(fn ($x) => $x->whereIn('valores_despues->aplicacion_id', $aplicaciones)
                            ->orWhereIn('valores_antes->aplicacion_id', $aplicaciones)));
                }
            })
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limite)->get();
    }

    /** Traduce los valores auditados a texto legible: ids → nombres, sin campos técnicos. */
    public function describir(?array $valores): array
    {
        static $nombres = null;
        $nombres ??= [
            'insumo_id' => Insumo::pluck('nombre', 'id'),
            'tipo_labor_id' => TipoLabor::pluck('nombre', 'id'),
            'plaga_enfermedad_id' => PlagaEnfermedad::pluck('nombre', 'id'),
            'categoria_calidad_id' => CategoriaCalidad::pluck('nombre', 'id'),
        ];
        $etiquetas = ['insumo_id' => 'producto', 'tipo_labor_id' => 'labor', 'plaga_enfermedad_id' => 'plaga', 'categoria_calidad_id' => 'calidad'];

        return collect($valores ?? [])
            ->except(self::OCULTOS)
            ->mapWithKeys(fn ($v, $k) => [($etiquetas[$k] ?? $k) => isset($nombres[$k]) ? ($nombres[$k][$v] ?? $v) : $v])
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->all();
    }
}

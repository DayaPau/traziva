<?php

namespace App\Http\Controllers;

use App\Models\Aplicacion;
use App\Models\EventoFitosanitario;
use App\Models\Plantacion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sección «Sanidad» (acta 26-nov #1): agrupa las aplicaciones (fertilizaciones, drench,
 * controles) y los eventos fitosanitarios de todas las plantaciones. Consulta: todos los roles.
 */
class SanidadController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'ver' => ['nullable', Rule::in(['aplicaciones', 'eventos'])],
            'plantacion_id' => ['nullable', 'integer'],
            'objetivo' => ['nullable', Rule::in(array_keys(Aplicacion::OBJETIVOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $ver = $f['ver'] ?? 'aplicaciones';
        $rango = fn ($q, string $col) => $q
            ->whereHas('plantacion')
            ->when($f['plantacion_id'] ?? null, fn ($q, $v) => $q->where('plantacion_id', $v))
            ->when($f['desde'] ?? null, fn ($q, $v) => $q->whereDate($col, '>=', $v))
            ->when($f['hasta'] ?? null, fn ($q, $v) => $q->whereDate($col, '<=', $v));

        $registros = $ver === 'eventos'
            ? $rango(EventoFitosanitario::with(['plantacion.cultivo', 'plantacion.nave', 'plaga'])->withCount('aplicaciones'), 'fecha_evento')
                ->orderByDesc('fecha_evento')->orderByDesc('id')->paginate(25)->withQueryString()
            : $rango(Aplicacion::with(['plantacion.cultivo', 'plantacion.nave', 'plaga', 'detalles.insumo', 'evento.plaga']), 'fecha_aplicacion')
                ->when($f['objetivo'] ?? null, fn ($q, $v) => $q->where('objetivo', $v))
                ->orderByDesc('fecha_aplicacion')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('sanidad.index', [
            'ver' => $ver,
            'registros' => $registros,
            'plantaciones' => Plantacion::with('cultivo')->orderBy('codigo')->get()->mapWithKeys(fn ($p) => [$p->id => "{$p->codigo} · {$p->cultivo->nombre}"]),
        ]);
    }
}

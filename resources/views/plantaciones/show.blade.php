@extends('layouts.app')
@section('titulo', $p->codigo)
@php
    $P = \App\Models\Plantacion::class;
    $kg = fn ($n) => $n === null ? '—' : number_format((float) $n, 2, ',', '.').' kg';
    $fecha = fn ($f) => $f?->format('d/m/Y') ?? '—';
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $pestanas = [
        'resumen' => 'Resumen',
        'labores' => 'Labores ('.$labores->count().')',
        'sanidad' => 'Sanidad ('.($aplicaciones->count() + $eventos->count()).')',
        'cosechas' => 'Cosechas ('.$cosechas->count().')',
        'observaciones' => 'Observaciones ('.$observaciones->count().')',
        'idc' => 'IDC',
        'historial' => 'Historial',
    ];
@endphp
@section('contenido')
<x-page-header :titulo="$p->cultivo->nombre.($p->nave ? ' · Nave '.$p->nave->numero : '')" :subtitulo="'Código '.$p->codigo.' · Siembra '.$p->siembra_texto">
    @can('update', $p)
        <a href="{{ route('plantaciones.edit', $p) }}" class="btn-primary"><x-icon name="lapiz" class="w-4 h-4" /> Editar</a>
    @endcan
    <a href="{{ route('plantaciones.index') }}" class="btn-secondary">Volver al listado</a>
</x-page-header>

<div class="flex flex-wrap items-center gap-2 mb-6">
    @include('plantaciones._insignias')
    @if($p->es_prueba)<x-badge color="azul">Datos de prueba</x-badge>@endif
</div>

{{-- Pestañas: la activa se guarda en la URL (#cosechas) para volver a ella tras registrar algo. --}}
<div x-data="{ tab: (location.hash.slice(1) in @js($pestanas)) ? location.hash.slice(1) : 'resumen' }"
     x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
    <nav class="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-gray-200 mb-6" role="tablist">
        @foreach($pestanas as $clave => $texto)
            <button type="button" role="tab" @click="tab = '{{ $clave }}'" :aria-selected="tab === '{{ $clave }}'"
                    class="whitespace-nowrap px-4 py-2.5 text-sm border-b-2 transition-colors"
                    :class="tab === '{{ $clave }}' ? 'border-agro-moss text-agro-moss font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                {{ $texto }}
            </button>
        @endforeach
    </nav>

    {{-- RESUMEN --}}
    <div x-show="tab === 'resumen'" role="tabpanel" class="grid gap-6 lg:grid-cols-3">
        <x-card titulo="Datos de la plantación" class="lg:col-span-2">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                @foreach([
                    'Cultivo' => $p->cultivo->nombre,
                    'Variedad' => $p->variedad ?? '—',
                    'Nave' => $p->nave ? 'Nave '.$p->nave->numero : '—',
                    'Fecha de siembra' => $p->siembra_texto.($p->fecha_siembra_precision !== 'dia' ? ' ('.mb_strtolower($P::PRECISIONES[$p->fecha_siembra_precision]).')' : ''),
                    'Camas' => $p->num_camas ?? '—',
                    'Plantas' => $p->num_plantas ?? '—',
                    'Inicio estimado de cosecha' => $fecha($p->fecha_inicio_cosecha_estimada),
                    'Inicio real de cosecha' => $fecha($p->fecha_inicio_cosecha_real),
                    'Salida estimada' => $fecha($p->fecha_salida_estimada),
                    'Meta productiva' => $p->meta_kg_por_cama ? $num($p->meta_kg_por_cama).' kg/cama · '.mb_strtolower($P::PERIODOS_META[$p->meta_periodo] ?? '') : '—',
                    'Responsable' => $p->responsable?->name ?? 'Sin asignar',
                    'Registrada por' => $p->creador?->name ?? 'Importación inicial',
                ] as $etiqueta => $valor)
                    <div><dt class="text-gray-500">{{ $etiqueta }}</dt><dd class="font-medium mt-0.5">{{ $valor }}</dd></div>
                @endforeach
            </dl>
            @if($p->observaciones)
                <div class="mt-6 rounded-xl bg-agro-cream p-4 text-sm whitespace-pre-line"><p class="font-medium mb-1">Observaciones</p>{{ $p->observaciones }}</div>
            @endif
        </x-card>
        <div class="space-y-6">
            <x-card titulo="Producción acumulada">
                <p class="text-3xl font-semibold text-agro-forest tabular-nums">{{ $kg($cosechas->sum('cantidad_aprovechable_kg')) }}</p>
                <p class="text-sm text-gray-500">aprovechables de {{ $kg($cosechas->sum('cantidad_kg')) }} cosechados en {{ $cosechas->count() }} cortes</p>
            </x-card>
            <x-card titulo="Registros">
                <ul class="text-sm space-y-1.5">
                    <li class="flex justify-between"><span>Labores culturales</span><span class="font-medium">{{ $labores->count() }}</span></li>
                    <li class="flex justify-between"><span>Aplicaciones</span><span class="font-medium">{{ $aplicaciones->count() }}</span></li>
                    <li class="flex justify-between"><span>Eventos fitosanitarios</span><span class="font-medium">{{ $eventos->count() }}</span></li>
                    <li class="flex justify-between"><span>Cosechas</span><span class="font-medium">{{ $cosechas->count() }}</span></li>
                </ul>
            </x-card>
            @can('delete', $p)
                @unless($p->tieneRegistros())
                    <form method="POST" action="{{ route('plantaciones.destroy', $p) }}" onsubmit="return confirm('¿Eliminar la plantación {{ $p->codigo }}? Solo es posible porque aún no tiene registros.')">
                        @csrf @method('DELETE')
                        <button class="btn-secondary w-full !text-red-700"><x-icon name="basura" class="w-4 h-4" /> Eliminar (sin registros)</button>
                    </form>
                @endunless
            @endcan
        </div>
    </div>

    {{-- LABORES --}}
    <div x-show="tab === 'labores'" x-cloak role="tabpanel" class="space-y-6">
        @can('registrar', $p)
            <x-card titulo="Registrar labor cultural">
                @if($tiposLabor->isEmpty())
                    <x-alert tipo="aviso">No hay tipos de labor activos. Créalos en <a class="underline" href="{{ route('catalogos.index', 'tipos-labor') }}">Catálogos → Tipos de labor</a>.</x-alert>
                @else
                    <form method="POST" action="{{ route('labores.store', $p) }}" class="grid gap-4 md:grid-cols-[1fr_auto_2fr_auto] items-end">
                        @csrf
                        @include('labores._campos', ['tipos' => $tiposLabor])
                        <button class="btn-primary">Registrar</button>
                    </form>
                @endif
            </x-card>
        @endcan
        @if($labores->isEmpty())
            <x-card><x-empty-state titulo="Sin labores culturales registradas" icono="portapapeles" /></x-card>
        @else
            <x-table>
                <x-slot:head><th>Fecha</th><th>Labor</th><th>Descripción</th><th>Observaciones</th><th>Registró</th>@can('registrar', $p)<th></th>@endcan</x-slot:head>
                @foreach($labores as $l)
                    <tr><td class="whitespace-nowrap">{{ $fecha($l->fecha) }}</td><td class="font-medium">{{ $l->tipo->nombre }}</td>
                        <td>{{ $l->descripcion ?? '—' }}</td><td class="text-gray-600">{{ $l->observaciones ?? '—' }}</td><td>{{ $l->registrador?->name ?? 'Importación' }}</td>
                        @can('registrar', $p)<td class="text-right"><a href="{{ route('labores.edit', $l) }}" class="text-agro-moss font-medium hover:underline">Editar</a></td>@endcan
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>

    {{-- SANIDAD: aplicaciones (fertilizaciones, drench, controles) y eventos fitosanitarios (acta 26-nov #1) --}}
    <div x-show="tab === 'sanidad'" x-cloak role="tabpanel" class="space-y-6">
        <x-card titulo="Aplicaciones" subtitulo="Fertilizaciones, drench y controles fitosanitarios, con todos sus productos y dosis.">
            <x-slot:acciones>
                @can('registrar', $p)<a href="{{ route('aplicaciones.create', $p) }}" class="btn-primary"><x-icon name="mas" class="w-4 h-4" /> Registrar aplicación</a>@endcan
            </x-slot:acciones>
            @if($aplicaciones->isEmpty())
                <x-empty-state titulo="Sin aplicaciones registradas" icono="escudo" />
            @else
                <x-table class="!shadow-none">
                    <x-slot:head><th>Fecha</th><th>Objetivo</th><th>Productos y dosis</th><th>Evento</th>@can('registrar', $p)<th></th>@endcan</x-slot:head>
                    @foreach($aplicaciones as $a)
                        <tr class="align-top">
                            <td class="whitespace-nowrap">{{ $fecha($a->fecha_aplicacion) }}</td>
                            <td>{{ \App\Models\Aplicacion::OBJETIVOS[$a->objetivo] ?? $a->objetivo }}@if($a->plaga)<p class="text-xs text-gray-500">{{ $a->plaga->nombre }}</p>@endif</td>
                            <td>@include('sanidad._aplicacion')</td>
                            <td class="text-sm text-gray-600">{{ $a->evento?->resumen ?? '—' }}</td>
                            @can('registrar', $p)<td class="text-right"><a href="{{ route('aplicaciones.edit', $a) }}" class="text-agro-moss font-medium hover:underline">Editar</a></td>@endcan
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-card titulo="Eventos fitosanitarios" subtitulo="Aparición de plagas o enfermedades y su nivel de afectación.">
            <x-slot:acciones>
                @can('registrar', $p)<a href="{{ route('eventos.create', $p) }}" class="btn-primary"><x-icon name="mas" class="w-4 h-4" /> Registrar evento</a>@endcan
            </x-slot:acciones>
            @if($eventos->isEmpty())
                <x-empty-state titulo="Sin eventos fitosanitarios registrados" icono="escudo" />
            @else
                <x-table class="!shadow-none">
                    <x-slot:head><th>Fecha</th><th>Plaga / enfermedad</th><th>Nivel</th><th>Descripción</th>@can('registrar', $p)<th></th>@endcan</x-slot:head>
                    @foreach($eventos as $e)
                        <tr><td class="whitespace-nowrap">{{ $fecha($e->fecha_evento) }}</td><td class="font-medium">{{ $e->plaga->nombre }}</td>
                            <td>@if($e->nivel_afectacion)<x-badge :color="['bajo' => 'verde', 'medio' => 'amarillo', 'alto' => 'rojo'][$e->nivel_afectacion]">{{ ucfirst($e->nivel_afectacion) }}</x-badge>@else — @endif</td>
                            <td>{{ $e->descripcion ?? '—' }}</td>
                            @can('registrar', $p)<td class="text-right"><a href="{{ route('eventos.edit', $e) }}" class="text-agro-moss font-medium hover:underline">Editar</a></td>@endcan
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>

    {{-- COSECHAS --}}
    <div x-show="tab === 'cosechas'" x-cloak role="tabpanel" class="space-y-6">
        @can('registrar', $p)
            <x-card titulo="Registrar cosecha" subtitulo="La cantidad aprovechable se calcula sola (cantidad − merma). Al guardar se recalcula el IDC parcial.">
                <form method="POST" action="{{ route('cosechas.store', $p) }}" class="space-y-4">
                    @csrf
                    @include('cosechas._campos')
                    <button class="btn-primary">Registrar cosecha</button>
                </form>
            </x-card>
        @endcan
        @if($cosechas->isEmpty())
            <x-card><x-empty-state titulo="Sin cosechas registradas" icono="cosecha" /></x-card>
        @else
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="card !p-4"><p class="text-sm text-gray-500">Cosechado</p><p class="text-xl font-semibold tabular-nums">{{ $kg($cosechas->sum('cantidad_kg')) }}</p></div>
                <div class="card !p-4"><p class="text-sm text-gray-500">Merma</p><p class="text-xl font-semibold tabular-nums">{{ $kg($cosechas->sum('merma_kg')) }}</p></div>
                <div class="card !p-4"><p class="text-sm text-gray-500">Aprovechable acumulado</p><p class="text-xl font-semibold tabular-nums text-agro-forest">{{ $kg($cosechas->sum('cantidad_aprovechable_kg')) }}</p></div>
            </div>
            <x-table>
                <x-slot:head><th>Fecha</th><th class="text-right">Cantidad</th><th class="text-right">Merma</th><th class="text-right">Aprovechable</th><th>Calidad</th><th>Observaciones</th>@can('registrar', $p)<th></th>@endcan</x-slot:head>
                @foreach($cosechas as $c)
                    <tr><td class="whitespace-nowrap">{{ $fecha($c->fecha_cosecha) }}</td><td class="text-right tabular-nums">{{ $kg($c->cantidad_kg) }}</td>
                        <td class="text-right tabular-nums">{{ $kg($c->merma_kg) }}</td><td class="text-right tabular-nums font-medium">{{ $kg($c->cantidad_aprovechable_kg) }}</td>
                        <td>{{ $c->calidad?->nombre ?? '—' }}</td><td class="text-gray-600">{{ $c->observaciones ?? '—' }}</td>
                        @can('registrar', $p)<td class="text-right"><a href="{{ route('cosechas.edit', $c) }}" class="text-agro-moss font-medium hover:underline">Editar</a></td>@endcan
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>

    {{-- OBSERVACIONES ETIQUETADAS (acta 26-nov #4) --}}
    <div x-show="tab === 'observaciones'" x-cloak role="tabpanel" class="space-y-6">
        @can('registrar', $p)
            <x-card titulo="Registrar observación" subtitulo="La etiqueta permite que el IDC la interprete: «inicio de nueva cosecha» y «terminación de cosecha» delimitan los ciclos.">
                <form method="POST" action="{{ route('observaciones.store', $p) }}" class="space-y-4">
                    @csrf
                    @include('observaciones._campos')
                    <button class="btn-primary">Registrar observación</button>
                </form>
            </x-card>
        @endcan
        @if($observaciones->isEmpty())
            <x-card><x-empty-state titulo="Sin observaciones etiquetadas" icono="portapapeles" /></x-card>
        @else
            @php $etqColor = ['inicio_cosecha' => 'verde', 'terminacion_cosecha' => 'tierra', 'problema_siembra' => 'rojo', 'otra' => 'gris']; @endphp
            <x-card>
                <ol class="divide-y divide-gray-100">
                    @foreach($observaciones as $o)
                        <li class="py-3 flex flex-wrap gap-x-4 gap-y-1 items-start">
                            <span class="text-sm tabular-nums text-gray-500 w-24 shrink-0">{{ $fecha($o->fecha) }}</span>
                            <div class="flex-1 min-w-0">
                                <x-badge :color="$etqColor[$o->etiqueta] ?? 'gris'">{{ \App\Models\Observacion::ETIQUETAS[$o->etiqueta] ?? $o->etiqueta }}</x-badge>
                                <p class="mt-1 whitespace-pre-line">{{ $o->texto }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $o->registrador?->name ?? '—' }}</p>
                            </div>
                            @can('update', $o)<a href="{{ route('observaciones.edit', $o) }}" class="text-agro-moss text-sm font-medium hover:underline">Editar</a>@endcan
                        </li>
                    @endforeach
                </ol>
            </x-card>
        @endif
    </div>

    {{-- IDC --}}
    <div x-show="tab === 'idc'" x-cloak role="tabpanel" class="space-y-6">
        <x-alert tipo="aviso"><strong>Referencial.</strong> El Índice de Desempeño del Cultivo usa una fórmula en borrador ({{ config('traziva.idc.version') }}) pendiente de validar con el tutor y Amanecer. No es un diagnóstico agronómico.</x-alert>
        <x-card titulo="Último cálculo">
            <x-slot:acciones>
                @can('registrar', $p)
                    <form method="POST" action="{{ route('plantaciones.idc', $p) }}">@csrf <button class="btn-secondary">Recalcular IDC</button></form>
                @endcan
            </x-slot:acciones>
            @if(! $p->ultimoIdc)
                <x-empty-state titulo="Aún no se ha calculado el IDC" icono="medidor" />
            @else
                @php
                    $u = $p->ultimoIdc;
                    // Nombre legible y qué significa el valor crudo de cada variable (ver IdcCalculator).
                    $vars = [
                        'rendimiento' => ['Rendimiento', 'kg cosechados vs. meta del período'],
                        'calidad' => ['Calidad', 'orden promedio de calidad ponderado por kg'],
                        'aprovechamiento' => ['Aprovechamiento', 'kg aprovechables (1 − merma)'],
                        'constancia' => ['Constancia', 'días con registros (labores, aplicaciones, eventos)'],
                        'estimacion_cosecha' => ['Estimación de cosecha', 'días de desfase vs. inicio estimado · informativa'],
                    ];
                    $etiquetaCat = ['alto' => 'Alto', 'medio' => 'Medio', 'bajo' => 'Bajo', 'incompleto' => 'Incompleto'];
                @endphp
                <div class="flex flex-wrap items-baseline gap-3 mb-1">
                    <span class="text-4xl font-semibold tabular-nums">{{ $u->puntaje !== null ? number_format($u->puntaje, 1, ',', '') : '—' }}</span>
                    <span class="text-gray-500">/ 100</span>
                    @include('plantaciones._idc', ['idc' => $u])
                    <span class="text-sm font-medium">Desempeño {{ mb_strtolower($etiquetaCat[$u->categoria]) }}</span>
                </div>
                <p class="text-sm text-gray-500 mb-4">
                    Calculado el {{ $u->calculado_en->format('d/m/Y H:i') }} · fórmula {{ $u->version_formula }} (borrador)
                    @if($u->periodo_desde) · período evaluado {{ $u->periodo_desde->format('d/m/Y') }} – {{ $u->periodo_hasta?->format('d/m/Y') }} @endif
                    · rangos: alto ≥ {{ config('traziva.idc.rangos.alto') }}, medio ≥ {{ config('traziva.idc.rangos.medio') }}
                </p>
                @if($u->datos_faltantes)
                    <x-alert tipo="info" class="mb-4">
                        <p class="font-medium">Faltan datos para calcular el IDC:</p>
                        <ul class="list-disc pl-5 mt-1">@foreach($u->datos_faltantes as $falta)<li>{{ $falta }}</li>@endforeach</ul>
                    </x-alert>
                @endif
                @if($u->variables->isNotEmpty())
                    <x-table>
                        <x-slot:head><th>Variable</th><th class="text-right">Valor crudo</th><th class="text-right">Normalizado (0–100)</th><th class="text-right">Peso</th></x-slot:head>
                        @foreach($u->variables as $v)
                            <tr @class(['text-gray-500' => (float) $v->peso === 0.0])>
                                <td><p class="font-medium">{{ $vars[$v->variable][0] ?? $v->variable }}</p><p class="text-xs text-gray-500">{{ $vars[$v->variable][1] ?? '' }}</p></td>
                                <td class="text-right tabular-nums">{{ $v->valor_crudo !== null ? $num($v->valor_crudo) : '—' }}</td>
                                <td class="text-right tabular-nums">{{ $v->valor_normalizado !== null ? $num($v->valor_normalizado) : '—' }}</td>
                                <td class="text-right tabular-nums">{{ number_format($v->peso * 100, 0) }} %</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            @endif
        </x-card>
        @if($calculosIdc->count() > 1)
            <x-card titulo="Historial de cálculos">
                <ul class="text-sm divide-y divide-gray-100">
                    @foreach($calculosIdc as $c)
                        <li class="py-2 flex flex-wrap gap-3 justify-between"><span>{{ $c->calculado_en->format('d/m/Y H:i') }} · {{ $c->tipo }}</span>
                            <span>{{ $c->puntaje !== null ? number_format($c->puntaje, 1, ',', '') : 'Incompleto' }} · {{ $c->version_formula }}</span></li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    </div>

    {{-- HISTORIAL --}}
    <div x-show="tab === 'historial'" x-cloak role="tabpanel">
        @if($historial->isEmpty())
            <x-card><x-empty-state titulo="Sin cambios auditados" icono="auditoria">Los registros importados desde Excel no generan historial individual.</x-empty-state></x-card>
        @else
            @php $nombres = \App\Services\Plantaciones\HistorialPlantacion::ENTIDADES; @endphp
            <x-table>
                <x-slot:head><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Registro</th><th>Detalle</th></x-slot:head>
                @foreach($historial as $h)
                    <tr class="align-top">
                        <td class="whitespace-nowrap">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $h->user?->name ?? 'Sistema' }}</td>
                        <td><x-badge :color="['crear' => 'verde', 'modificar' => 'amarillo', 'eliminar' => 'rojo'][$h->accion] ?? 'gris'">{{ ucfirst($h->accion) }}</x-badge></td>
                        <td>{{ $nombres[$h->entidad] ?? $h->entidad }} #{{ $h->entidad_id }}</td>
                        <td class="text-xs text-gray-600">
                            @if($h->accion === 'modificar')
                                @php $antes = $describir($h->valores_antes); @endphp
                                @foreach($describir($h->valores_despues) as $campo => $nuevo)
                                    <div><span class="font-medium">{{ $campo }}</span>: {{ $antes[$campo] ?? '∅' }} → {{ $nuevo }}</div>
                                @endforeach
                            @else
                                {{-- Alta o baja: valores del registro, con nombres legibles (p. ej. producto y dosis) --}}
                                @foreach($describir($h->accion === 'eliminar' ? $h->valores_antes : $h->valores_despues) as $campo => $valor)
                                    <span class="inline-block mr-2"><span class="font-medium">{{ $campo }}</span>: {{ is_scalar($valor) ? \Illuminate\Support\Str::limit((string) $valor, 60) : '…' }}</span>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>
</div>
@endsection

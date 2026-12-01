@extends('layouts.app')
@section('titulo', 'Sanidad')
@php $nivelColor = ['bajo' => 'verde', 'medio' => 'amarillo', 'alto' => 'rojo']; @endphp
@section('contenido')
<x-page-header titulo="Sanidad" subtitulo="Eventos fitosanitarios (aplicación, plaga, dosis y fecha) de todas las plantaciones. Para registrar uno, abre la plantación → pestaña «Sanidad»." />

<nav class="flex flex-wrap gap-2 mb-6" aria-label="Tipo de registro">
    @foreach(['eventos' => 'Eventos fitosanitarios', 'monitoreo' => 'Monitoreo de plagas'] as $v => $t)
        <a href="{{ route('sanidad.index', array_filter(['ver' => $v === 'eventos' ? null : $v, 'plantacion_id' => request('plantacion_id')])) }}" @if($ver === $v) aria-current="page" @endif
           class="rounded-full px-4 py-1.5 text-sm border {{ $ver === $v ? 'bg-agro-moss text-white border-agro-moss' : 'bg-white text-gray-700 border-gray-200 hover:border-agro-moss' }}">{{ $t }}</a>
    @endforeach
</nav>

@if($ver === 'monitoreo')
    <x-alert tipo="info" class="mb-6">Registro <strong>opcional</strong> de cuándo aparece una plaga o enfermedad y con qué nivel de daño (bajo, medio, alto), antes de aplicar un producto.</x-alert>
@endif

<form method="GET" class="card !p-4 mb-6 grid gap-3 md:grid-cols-2 lg:grid-cols-[2fr_1fr_auto_auto_auto]">
    @if($ver === 'monitoreo')<input type="hidden" name="ver" value="monitoreo">@endif
    <select name="plantacion_id" class="input-modern" aria-label="Plantación">
        <option value="">Todas las plantaciones</option>
        @foreach($plantaciones as $id => $t)<option value="{{ $id }}" @selected(request('plantacion_id') == $id)>{{ $t }}</option>@endforeach
    </select>
    @if($ver === 'eventos')
        <select name="objetivo" class="input-modern" aria-label="Tipo">
            <option value="">Plagas y fertilizaciones</option>
            <option value="control_fitosanitario" @selected(request('objetivo') === 'control_fitosanitario')>Solo control de plagas</option>
            <option value="fertilizacion" @selected(request('objetivo') === 'fertilizacion')>Solo fertilizaciones</option>
            <option value="otro" @selected(request('objetivo') === 'otro')>Otros</option>
        </select>
    @else
        <span class="hidden lg:block"></span>
    @endif
    <input type="date" name="desde" value="{{ request('desde') }}" class="input-modern" aria-label="Desde">
    <input type="date" name="hasta" value="{{ request('hasta') }}" class="input-modern" aria-label="Hasta">
    <button class="btn-secondary">Filtrar</button>
</form>

@if($registros->isEmpty())
    <x-card>
        <x-empty-state :titulo="$ver === 'monitoreo' ? 'Sin monitoreos de plagas registrados' : 'No hay eventos fitosanitarios con esos filtros'" icono="escudo">
            @if($ver === 'monitoreo') Es opcional: se registra desde la plantación → pestaña «Sanidad» → «Registrar monitoreo». @endif
        </x-empty-state>
    </x-card>
@elseif($ver === 'eventos')
    {{-- Mismas columnas que el Excel de Amanecer: Aplicación · Plaga · Dosis · Fecha --}}
    <x-table>
        <x-slot:head><th>Fecha</th><th>Plantación</th><th>Aplicación</th><th>Plaga</th><th>Dosis</th><th class="text-right">Acciones</th></x-slot:head>
        @foreach($registros as $a)
            <tr class="align-top">
                <td class="whitespace-nowrap">{{ $a->fecha_aplicacion->format('d/m/Y') }}</td>
                <td>
                    <a href="{{ route('plantaciones.show', $a->plantacion_id) }}#sanidad" class="font-mono text-xs text-agro-moss hover:underline">{{ $a->plantacion->codigo }}</a>
                    @if($a->plantacion->es_prueba)<x-badge color="azul" class="ml-1">Prueba</x-badge>@endif
                    <p class="text-xs text-gray-500">{{ $a->plantacion->cultivo->nombre }}</p>
                </td>
                @include('sanidad._aplicacion')
                <td class="text-right">@can('update', $a)<a href="{{ route('aplicaciones.edit', $a) }}" class="text-agro-moss font-medium hover:underline">Editar</a>@endcan</td>
            </tr>
        @endforeach
    </x-table>
@else
    <x-table>
        <x-slot:head><th>Fecha</th><th>Plantación</th><th>Plaga / enfermedad</th><th>Nivel</th><th>Descripción</th><th class="text-right">Eventos ligados</th><th class="text-right">Acciones</th></x-slot:head>
        @foreach($registros as $e)
            <tr>
                <td class="whitespace-nowrap">{{ $e->fecha_evento->format('d/m/Y') }}</td>
                <td>
                    <a href="{{ route('plantaciones.show', $e->plantacion_id) }}#sanidad" class="font-mono text-xs text-agro-moss hover:underline">{{ $e->plantacion->codigo }}</a>
                    <p class="text-xs text-gray-500">{{ $e->plantacion->cultivo->nombre }}</p>
                </td>
                <td class="font-medium">{{ $e->plaga->nombre }}</td>
                <td>@if($e->nivel_afectacion)<x-badge :color="$nivelColor[$e->nivel_afectacion]">{{ ucfirst($e->nivel_afectacion) }}</x-badge>@else — @endif</td>
                <td class="text-gray-600">{{ $e->descripcion ?? '—' }}</td>
                <td class="text-right tabular-nums">{{ $e->aplicaciones_count }}</td>
                <td class="text-right">@can('update', $e)<a href="{{ route('eventos.edit', $e) }}" class="text-agro-moss font-medium hover:underline">Editar</a>@endcan</td>
            </tr>
        @endforeach
    </x-table>
@endif
<div class="mt-4">{{ $registros->links() }}</div>
@endsection

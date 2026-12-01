@extends('layouts.app')
@php
    $editando = $aplicacion->exists;
    $D = \App\Models\AplicacionDetalle::class;
    // Filas iniciales: lo que se envió (si hubo errores), lo guardado, o una fila vacía.
    $filas = old('detalles', $editando
        ? $aplicacion->detalles->map->only(['insumo_id', 'dosis_cantidad', 'dosis_unidad', 'base_tipo', 'base_valor'])->values()->all()
        : [['insumo_id' => '', 'dosis_cantidad' => '', 'dosis_unidad' => 'ml', 'base_tipo' => 'por_volumen_mezcla', 'base_valor' => '']]);
    // Valores como texto: los <select> de Alpine comparan por cadena (evita que no se marque el producto guardado).
    $filas = array_map(fn ($f) => array_map(fn ($v) => $v === null ? '' : (string) (is_float($v) ? rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') : $v), (array) $f), array_values($filas));
@endphp
@section('titulo', $editando ? 'Editar evento fitosanitario' : 'Registrar evento fitosanitario')
@section('contenido')
<x-page-header :titulo="$editando ? 'Editar evento fitosanitario' : 'Registrar evento fitosanitario'"
               :subtitulo="$p->codigo.' · '.$p->cultivo->nombre.($p->nave ? ' · Nave '.$p->nave->numero : '')">
    <a href="{{ route('plantaciones.show', $p) }}#sanidad" class="btn-secondary">Volver</a>
</x-page-header>

<form method="POST" action="{{ $editando ? route('aplicaciones.update', $aplicacion) : route('aplicaciones.store', $p) }}" class="space-y-6"
      x-data="{
          objetivo: @js(old('objetivo', $aplicacion->objetivo)),
          filas: @js(array_values($filas)),
          nueva() { this.filas.push({ insumo_id: '', dosis_cantidad: '', dosis_unidad: 'ml', base_tipo: 'por_volumen_mezcla', base_valor: '' }); },
          quitar(i) { if (this.filas.length > 1) this.filas.splice(i, 1); },
      }">
    @csrf
    @if($editando) @method('PUT') @endif

    <x-card titulo="Datos del evento" subtitulo="Aplicación de uno o varios productos: fertilización o control de una plaga o enfermedad.">
        <div class="grid gap-5 md:grid-cols-3">
            <x-input name="fecha_aplicacion" label="Fecha *" type="date" :value="$aplicacion->fecha_aplicacion?->format('Y-m-d')" required
                     max="{{ today()->toDateString() }}" min="{{ $p->fecha_siembra?->toDateString() }}" />
            <x-select name="objetivo" label="Objetivo *" :opciones="\App\Models\Aplicacion::OBJETIVOS" :valor="$aplicacion->objetivo" x-model="objetivo" />
            <div x-show="objetivo === 'control_fitosanitario'" x-cloak>
                <x-select name="plaga_enfermedad_id" label="Plaga o enfermedad *" :opciones="$plagas" :valor="$aplicacion->plaga_enfermedad_id" vacio="Selecciona…" />
            </div>
            <div class="md:col-span-3">
                <x-select name="evento_fitosanitario_id" label="Monitoreo de plaga relacionado (opcional)" :opciones="$eventos"
                          :valor="$aplicacion->evento_fitosanitario_id" vacio="{{ $eventos->isEmpty() ? 'Esta plantación no tiene monitoreos registrados' : 'Ninguno' }}" />
            </div>
        </div>
    </x-card>

    <x-card titulo="Productos y dosis" subtitulo="Cada producto con su dosis: cantidad, unidad y si va en litros de mezcla o por planta.">
        @error('detalles')<x-alert tipo="error" class="mb-4">{{ $message }}</x-alert>@enderror
        <div class="space-y-4">
            <template x-for="(f, i) in filas" :key="i">
                <div class="rounded-xl border border-gray-200 p-4 grid gap-3 md:grid-cols-[2fr_1fr_1fr_1.4fr_1fr_auto] items-end">
                    <div>
                        <label class="label" :for="'insumo_' + i">Producto *</label>
                        <select class="input-modern" :id="'insumo_' + i" :name="'detalles[' + i + '][insumo_id]'" x-model="f.insumo_id" required>
                            <option value="">Selecciona…</option>
                            @foreach($insumos as $ins)<option value="{{ $ins->id }}">{{ $ins->nombre }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" :for="'dosis_' + i">Dosis *</label>
                        <input class="input-modern" type="number" step="0.01" min="0.01" :id="'dosis_' + i" :name="'detalles[' + i + '][dosis_cantidad]'" x-model="f.dosis_cantidad" required>
                    </div>
                    <div>
                        <label class="label" :for="'unidad_' + i">Unidad *</label>
                        <select class="input-modern" :id="'unidad_' + i" :name="'detalles[' + i + '][dosis_unidad]'" x-model="f.dosis_unidad">
                            @foreach($D::UNIDADES as $v => $t)<option value="{{ $v }}">{{ $t }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" :for="'base_' + i">Base *</label>
                        <select class="input-modern" :id="'base_' + i" :name="'detalles[' + i + '][base_tipo]'" x-model="f.base_tipo">
                            @foreach($D::BASES as $v => $t)<option value="{{ $v }}">{{ $t }}</option>@endforeach
                        </select>
                    </div>
                    <div x-show="f.base_tipo === 'por_volumen_mezcla'">
                        <label class="label" :for="'litros_' + i">Litros de mezcla *</label>
                        <input class="input-modern" type="number" step="0.1" min="0.1" :id="'litros_' + i" :name="'detalles[' + i + '][base_valor]'" x-model="f.base_valor"
                               :disabled="f.base_tipo !== 'por_volumen_mezcla'">
                    </div>
                    <div x-show="f.base_tipo !== 'por_volumen_mezcla'" class="text-sm text-gray-500 pb-3">por planta</div>
                    <button type="button" class="btn-secondary !px-3" @click="quitar(i)" :disabled="filas.length === 1" :aria-label="'Quitar producto ' + (i + 1)">
                        <x-icon name="basura" class="w-4 h-4" />
                    </button>
                    <p class="md:col-span-6 text-xs text-gray-500"
                       x-text="f.dosis_cantidad ? ('Dosis: ' + f.dosis_cantidad + ' ' + (f.dosis_unidad === 'l' ? 'L' : f.dosis_unidad) + (f.base_tipo === 'por_planta' ? ' por planta' : (' en ' + (f.base_valor || '…') + ' L de mezcla'))) : ''"></p>
                </div>
            </template>
        </div>
        @foreach($errors->get('detalles.*') as $mensajes)
            @foreach($mensajes as $m)<p class="text-xs text-red-600 mt-2">{{ $m }}</p>@endforeach
        @endforeach
        <button type="button" class="btn-secondary mt-4" @click="nueva()" x-show="filas.length < 10"><x-icon name="mas" class="w-4 h-4" /> Agregar otro producto</button>
    </x-card>

    <x-card>
        <label for="observaciones" class="label">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="3" maxlength="2000" class="input-modern">{{ old('observaciones', $aplicacion->observaciones) }}</textarea>
    </x-card>

    <div class="flex gap-3">
        <button class="btn-primary">{{ $editando ? 'Guardar cambios' : 'Registrar evento fitosanitario' }}</button>
        <a href="{{ route('plantaciones.show', $p) }}#sanidad" class="btn-secondary">Cancelar</a>
    </div>
</form>
@endsection

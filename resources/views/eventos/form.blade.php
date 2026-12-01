@extends('layouts.app')
@php $editando = $evento->exists; @endphp
@section('titulo', $editando ? 'Editar monitoreo de plaga' : 'Registrar monitoreo de plaga')
@section('contenido')
<x-page-header :titulo="$editando ? 'Editar monitoreo de plaga' : 'Registrar monitoreo de plaga'"
               :subtitulo="$p->codigo.' · '.$p->cultivo->nombre.($p->nave ? ' · Nave '.$p->nave->numero : '')">
    <a href="{{ route('plantaciones.show', $p) }}#sanidad" class="btn-secondary">Volver</a>
</x-page-header>

<x-card class="max-w-2xl" subtitulo="Opcional: registra cuándo apareció una plaga o enfermedad y su nivel de daño. Después puedes ligarlo al evento fitosanitario (aplicación) con que se controló.">
    @if($plagas->isEmpty())
        <x-alert tipo="aviso">No hay plagas ni enfermedades activas. Créalas en <a class="underline" href="{{ route('catalogos.index', 'plagas') }}">Catálogos → Plagas y enfermedades</a>.</x-alert>
    @else
    <form method="POST" action="{{ $editando ? route('eventos.update', $evento) : route('eventos.store', $p) }}" class="space-y-5">
        @csrf
        @if($editando) @method('PUT') @endif
        <div class="grid gap-5 md:grid-cols-2">
            <x-select name="plaga_enfermedad_id" label="Plaga o enfermedad *" :opciones="$plagas" :valor="$evento->plaga_enfermedad_id" vacio="Selecciona…" required />
            <x-input name="fecha_evento" label="Fecha *" type="date" :value="$evento->fecha_evento?->format('Y-m-d')" required
                     max="{{ today()->toDateString() }}" min="{{ $p->fecha_siembra?->toDateString() }}" />
        </div>
        <fieldset>
            <legend class="label">Nivel de afectación *</legend>
            <div class="flex flex-wrap gap-2">
                @foreach(\App\Models\EventoFitosanitario::NIVELES as $v => $t)
                    <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm cursor-pointer hover:bg-agro-cream has-[:checked]:border-agro-moss has-[:checked]:bg-agro-cream">
                        <input type="radio" name="nivel_afectacion" value="{{ $v }}" @checked(old('nivel_afectacion', $evento->nivel_afectacion) === $v) class="text-agro-moss focus:ring-agro-moss"> {{ $t }}
                    </label>
                @endforeach
            </div>
            @error('nivel_afectacion')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </fieldset>
        <div>
            <label for="descripcion" class="label">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000" class="input-modern" placeholder="Ej.: presencia en camas 2 y 3, hojas con manchas">{{ old('descripcion', $evento->descripcion) }}</textarea>
            @error('descripcion')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button class="btn-primary">{{ $editando ? 'Guardar cambios' : 'Registrar monitoreo' }}</button>
            <a href="{{ route('plantaciones.show', $p) }}#sanidad" class="btn-secondary">Cancelar</a>
        </div>
    </form>
    @endif
</x-card>
@endsection

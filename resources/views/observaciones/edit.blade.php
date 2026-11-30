@extends('layouts.app')
@section('titulo', 'Editar observación')
@section('contenido')
@php $p = $observacion->plantacion; @endphp
<x-page-header titulo="Editar observación" :subtitulo="$p->codigo.' · '.$p->cultivo->nombre.($p->nave ? ' · Nave '.$p->nave->numero : '')">
    <a href="{{ route('plantaciones.show', $p) }}#observaciones" class="btn-secondary">Volver</a>
</x-page-header>

<x-card class="max-w-2xl">
    <form method="POST" action="{{ route('observaciones.update', $observacion) }}" class="space-y-5">
        @csrf @method('PUT')
        @include('observaciones._campos')
        <div class="flex gap-3">
            <button class="btn-primary">Guardar cambios</button>
            <a href="{{ route('plantaciones.show', $p) }}#observaciones" class="btn-secondary">Cancelar</a>
        </div>
    </form>
</x-card>
@endsection

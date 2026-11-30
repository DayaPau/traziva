{{-- Campos de una observación etiquetada. Requiere $p y opcional $observacion. --}}
@php $observacion ??= null; @endphp
<div class="grid gap-4 md:grid-cols-[1fr_auto]">
    <x-select name="etiqueta" label="Etiqueta *" :opciones="\App\Models\Observacion::ETIQUETAS" :valor="$observacion?->etiqueta" vacio="Selecciona…" required />
    <x-input name="fecha_observacion" label="Fecha *" type="date" :value="$observacion?->fecha?->format('Y-m-d')" required
             max="{{ today()->toDateString() }}" min="{{ $p->fecha_siembra?->toDateString() }}" />
</div>
<div>
    <label for="texto" class="label">Observación *</label>
    <textarea id="texto" name="texto" rows="3" maxlength="2000" required class="input-modern"
              placeholder="Ej.: terminó la producción por ataque de ácaros en todas las camas">{{ old('texto', $observacion?->texto) }}</textarea>
    @error('texto')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>

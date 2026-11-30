{{-- Campos de una cosecha. Se puede escribir en g, kg o lb; el servidor guarda todo en kg (acta 26-nov #2).
     Vista previa del aprovechable en kg. Requiere $calidades [id => nombre], $p (plantación) y opcional $cosecha. --}}
@php $cosecha ??= null; @endphp
<div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4"
     x-data="{
        unidad: @js(old('unidad', 'kg')),
        cantidad: @js((float) old('cantidad_kg', $cosecha?->cantidad_kg ?? 0)),
        merma: @js((float) old('merma_kg', $cosecha?->merma_kg ?? 0)),
        factores: @js(\App\Http\Requests\CosechaRequest::UNIDADES),
        kg(v) { return (Number(v) || 0) * this.factores[this.unidad]; },
        fmt(v) { return v.toLocaleString('es-EC', { maximumFractionDigits: 3 }) + ' kg'; }
     }">
    <x-input name="fecha_cosecha" label="Fecha *" type="date" :value="$cosecha?->fecha_cosecha?->format('Y-m-d')" required
             max="{{ today()->toDateString() }}" min="{{ $p->fecha_siembra?->toDateString() }}" />
    <div>
        <label for="unidad" class="label">Unidad en que anotas</label>
        <select id="unidad" name="unidad" x-model="unidad" class="input-modern">
            <option value="kg">Kilogramos (kg)</option>
            <option value="g">Gramos (g)</option>
            <option value="lb">Libras (lb)</option>
        </select>
        <p class="text-xs text-gray-500 mt-1">Se guarda siempre en kg.</p>
    </div>
    <div>
        <x-input name="cantidad_kg" label="Cantidad cosechada *" type="number" step="0.001" min="0.001" :value="$cosecha?->cantidad_kg" required
                 x-model.number="cantidad" />
        <p class="text-xs text-gray-500 mt-1" x-show="unidad !== 'kg'" x-text="'= ' + fmt(kg(cantidad))"></p>
    </div>
    <div>
        <x-input name="merma_kg" label="Merma" type="number" step="0.001" min="0" :value="$cosecha?->merma_kg" x-model.number="merma"
                 ayuda="0 si no hubo pérdidas. Pasa a compostaje." />
        <p class="text-xs text-gray-500 mt-1" x-show="unidad !== 'kg'" x-text="'= ' + fmt(kg(merma))"></p>
    </div>
    <x-select name="categoria_calidad_id" label="Calidad (provisional)" :opciones="$calidades" :valor="$cosecha?->categoria_calidad_id" vacio="Selecciona…" />
    <div class="md:col-span-2">
        <label for="observaciones" class="label">Observaciones</label>
        <input id="observaciones" name="observaciones" value="{{ old('observaciones', $cosecha?->observaciones) }}" maxlength="1000" class="input-modern">
    </div>
    <div class="rounded-xl bg-agro-cream px-4 py-2.5 self-end">
        <p class="text-xs text-gray-500">Aprovechable (calculado)</p>
        <p class="font-semibold tabular-nums" :class="merma > cantidad ? 'text-red-600' : 'text-agro-forest'"
           x-text="merma > cantidad ? 'Merma mayor que la cantidad' : fmt(Math.max(0, kg(cantidad) - kg(merma)))"></p>
    </div>
</div>

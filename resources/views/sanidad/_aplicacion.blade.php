{{-- Productos y dosis de una aplicación (lista). Requiere $a con detalles.insumo cargados. --}}
<ul class="space-y-0.5">
    @foreach($a->detalles as $d)
        <li><span class="font-medium">{{ $d->insumo->nombre }}</span>: {{ $d->dosis_texto }}</li>
    @endforeach
</ul>

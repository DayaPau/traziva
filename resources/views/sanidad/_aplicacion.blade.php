{{-- Un evento fitosanitario (aplicación) en columnas como el Excel de Amanecer: Aplicación · Plaga · Dosis.
     Requiere $a con detalles.insumo y plaga cargados. Se usa dentro de un <tr>. --}}
<td>
    @foreach($a->detalles as $d)
        <p class="font-medium">{{ $d->insumo->nombre }}</p>
    @endforeach
</td>
<td>
    @if($a->objetivo === 'fertilizacion')
        <x-badge color="verde">Fertilización</x-badge>
    @elseif($a->plaga)
        <span class="font-medium">{{ $a->plaga->nombre }}</span>
    @else
        <span class="text-gray-500">{{ \App\Models\Aplicacion::OBJETIVOS[$a->objetivo] ?? '—' }}</span>
    @endif
    @if($a->evento)<p class="text-xs text-gray-500 mt-1">Monitoreo: {{ $a->evento->resumen }}</p>@endif
</td>
<td>
    @foreach($a->detalles as $d)
        <p class="whitespace-nowrap">{{ $d->dosis_texto }}</p>
    @endforeach
</td>

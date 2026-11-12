<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold">Detalle de recepción</h1></x-slot>
    <div class="mx-auto max-w-7xl space-y-5 p-6">
        <a class="text-[#0F6CBD] underline" href="{{ route('remesas.index') }}">Volver al historial</a>
        <div class="rounded-lg bg-white p-5 shadow-sm"><p><strong>Guía:</strong> {{ $remesa->guia_despacho }}</p><p><strong>Establecimiento:</strong> {{ $remesa->establecimiento }}</p><p><strong>Fecha:</strong> {{ $remesa->fecha_recepcion }}</p><p><strong>Responsable:</strong> {{ $remesa->usuario }}</p></div>
        <div class="overflow-x-auto rounded-lg bg-white p-4 shadow-sm"><table class="w-full text-left text-sm"><thead><tr><th>Producto</th><th>Lote</th><th>Vencimiento</th><th>Despachado</th><th>Recibido</th><th>Observación</th></tr></thead><tbody>
        @foreach ($detalles as $detalle)<tr class="border-t"><td class="py-3">{{ $detalle->producto }}</td><td>{{ $detalle->numero_lote }}</td><td>{{ $detalle->fecha_vencimiento }}</td><td>{{ $detalle->cantidad_despachada }}</td><td>{{ $detalle->cantidad_recibida }}</td><td>{{ $detalle->observacion ?? '—' }}</td></tr>@endforeach
        </tbody></table></div>
    </div>
</x-app-layout>

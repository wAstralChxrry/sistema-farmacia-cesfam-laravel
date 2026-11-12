<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold">Recepción de remesas</h1></x-slot>
    <div class="mx-auto max-w-7xl space-y-5 p-6">
        <div class="flex items-center justify-between"><p>Historial de remesas recibidas.</p><a class="rounded-lg bg-[#0F6CBD] px-4 py-2 text-white" href="{{ route('remesas.create') }}">Nueva recepción</a></div>
        @if (session('status')) <p role="status" class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</p> @endif
        <div class="overflow-x-auto rounded-lg bg-white p-4 shadow-sm">
            <table class="w-full text-left text-sm"><thead><tr><th>Guía</th><th>Fecha</th><th>Establecimiento</th><th>Responsable</th><th>Estado</th><th></th></tr></thead><tbody>
            @forelse ($remesas as $remesa)
                <tr class="border-t"><td class="py-3">{{ $remesa->guia_despacho }}</td><td>{{ $remesa->fecha_recepcion }}</td><td>{{ $remesa->establecimiento }}</td><td>{{ $remesa->usuario }}</td><td>{{ $remesa->estado }}</td><td><a class="text-[#0F6CBD] underline" href="{{ route('remesas.show', $remesa->id) }}">Ver detalle</a></td></tr>
            @empty <tr><td colspan="6" class="py-4">No hay remesas registradas.</td></tr> @endforelse
            </tbody></table><div class="mt-4">{{ $remesas->links() }}</div>
        </div>
    </div>
</x-app-layout>

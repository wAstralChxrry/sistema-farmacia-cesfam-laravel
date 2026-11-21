<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">← Volver al dashboard</a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F172A]">Historiales y reportes</h1>
            <p class="mt-1 text-sm text-[#64748B]">Consulta las entregas, remesas y pedidos registrados.</p>
            <a href="{{ route('reportes.kardex') }}" class="mt-2 inline-block text-sm font-semibold text-[#0F6CBD] underline">Ver Kardex e inventario histórico</a>
        </div>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-[#B91C1C] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <section class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm" aria-labelledby="filtros-title">
        <h2 id="filtros-title" class="font-semibold text-[#0F172A]">Filtrar historial</h2>
        <p class="mt-1 text-sm text-[#64748B]">Puedes combinar filtros o dejarlos vacíos para ver todos los registros.</p>
        <form method="GET" action="{{ route('reportes.index') }}" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <label class="text-sm font-medium text-[#334155]">Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
            <label class="text-sm font-medium text-[#334155]">Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
            <label class="text-sm font-medium text-[#334155]">Producto<select name="producto" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos los productos</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}" @selected(($filtros['producto'] ?? '') == $producto->id)>{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
            <label class="text-sm font-medium text-[#334155]">Usuario<select name="usuario" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos los usuarios</option>@foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected(($filtros['usuario'] ?? '') == $usuario->id)>{{ $usuario->name }}</option>@endforeach</select></label>
            <label class="text-sm font-medium text-[#334155]">Tipo de movimiento<select name="tipo" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos los tipos</option>@foreach (['entrega' => 'Entregas', 'remesa' => 'Remesas recibidas', 'pedido' => 'Pedidos'] as $valor => $nombre)<option value="{{ $valor }}" @selected(($filtros['tipo'] ?? '') === $valor)>{{ $nombre }}</option>@endforeach</select></label>
            <div class="flex flex-wrap gap-3 sm:col-span-2 xl:col-span-5"><button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white hover:bg-[#0B5595]">Aplicar filtros</button><a href="{{ route('reportes.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#94A3B8] px-4 text-sm font-semibold text-[#334155]">Limpiar filtros</a></div>
        </form>
    </section>

    <section class="mt-6 rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm" aria-labelledby="resultados-title">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="resultados-title" class="font-semibold text-[#0F172A]">Resultados</h2><p class="mt-1 text-sm text-[#64748B]">{{ number_format($movimientos->total(), 0, ',', '.') }} {{ $movimientos->total() === 1 ? 'registro' : 'registros' }}. Cada fila corresponde a un producto o lote.</p></div><div class="flex flex-wrap gap-2"><a href="{{ route('reportes.pdf', $filtros) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB]">Descargar PDF</a><a href="{{ route('reportes.excel', $filtros) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#0F766E] px-4 text-sm font-semibold text-[#0F766E] hover:bg-[#F0FDFA]">Descargar Excel</a></div></div>
        <p class="mt-3 text-xs text-[#64748B]">Las solicitudes pendientes de autorización se muestran con su estado y aún no son entregas confirmadas.</p>
        <p class="mt-1 text-xs text-[#64748B]">El PDF admite hasta 1.000 filas; para reportes mayores, acota los filtros o usa Excel.</p>
        <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm"><thead class="border-b border-[#CBD5E1] text-[#64748B]"><tr><th class="p-2">Fecha</th><th class="p-2">Tipo y referencia</th><th class="p-2">Producto y lote</th><th class="p-2">Cantidad</th><th class="p-2">Establecimiento</th><th class="p-2">Usuario</th><th class="p-2">Estado</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($movimientos as $movimiento)
                <tr><td class="p-2">{{ \Carbon\Carbon::parse($movimiento->fecha)->format('d-m-Y') }}</td><td class="p-2">{{ match ($movimiento->tipo) { 'entrega' => 'Entrega', 'remesa' => 'Remesa', 'pedido' => 'Pedido' } }} #{{ $movimiento->referencia }}</td><td class="p-2">{{ $movimiento->producto }} {{ $movimiento->concentracion }} @if($movimiento->lote)<span class="block text-xs text-[#64748B]">Lote: {{ $movimiento->lote }}</span>@endif</td><td class="p-2">{{ number_format($movimiento->cantidad, 0, ',', '.') }}</td><td class="p-2">{{ $movimiento->establecimiento ?? 'No registrado' }}</td><td class="p-2">{{ $movimiento->usuario }}</td><td class="p-2">{{ str_replace('_', ' ', ucfirst(mb_strtolower($movimiento->estado))) }}</td></tr>
            @empty
                <tr><td colspan="7" class="p-4 text-center text-[#64748B]">No hay registros con estos filtros. Prueba con otros criterios.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="mt-4">{{ $movimientos->links() }}</div>
    </section>
</x-app-layout>

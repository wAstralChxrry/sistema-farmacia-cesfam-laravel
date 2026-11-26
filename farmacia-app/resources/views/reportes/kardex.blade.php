<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('reportes.index') }}" class="text-sm font-semibold text-[#0F6CBD] underline">Volver a reportes</a>
        <h1 class="mt-2 text-2xl font-bold text-[#0F172A]">Kardex e inventario histórico</h1>
        <p class="mt-1 text-sm text-[#64748B]">Consulta la trazabilidad de entradas, salidas y traspasos por lote.</p>
    </x-slot>
    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="rounded-xl border border-[#CBD5E1] bg-white p-5">
        <nav class="flex flex-wrap gap-4" aria-label="Tipo de reporte">
            <a class="font-semibold text-[#0F6CBD] underline" href="{{ route('reportes.kardex', ['vista' => 'movimientos']) }}" @if(! $historico) aria-current="page" @endif>Movimientos de inventario</a>
            <a class="font-semibold text-[#0F6CBD] underline" href="{{ route('reportes.kardex', ['vista' => 'historico']) }}" @if($historico) aria-current="page" @endif>Inventario histórico</a>
        </nav>
        <form method="GET" action="{{ route('reportes.kardex') }}" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <input type="hidden" name="vista" value="{{ $historico ? 'historico' : 'movimientos' }}">
            @if ($historico)
                <label>Fecha de corte<input type="date" name="corte" required max="{{ today()->toDateString() }}" value="{{ $filtros['corte'] }}" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
            @else
                <label>Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <label>Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <label>Movimiento<select name="sentido" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos</option><option value="entrada" @selected(($filtros['sentido'] ?? '') === 'entrada')>Entradas</option><option value="salida" @selected(($filtros['sentido'] ?? '') === 'salida')>Salidas</option><option value="perdida" @selected(($filtros['sentido'] ?? '') === 'perdida')>Pérdidas</option></select></label>
                <label>Usuario<select name="usuario" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos</option>@foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected(($filtros['usuario'] ?? '') == $usuario->id)>{{ $usuario->name }}</option>@endforeach</select></label>
            @endif
            <label>Producto<select name="producto" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}" @selected(($filtros['producto'] ?? '') == $producto->id)>{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
            <label>Establecimiento<select name="establecimiento" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Todos</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}" @selected(($filtros['establecimiento'] ?? '') == $establecimiento->id)>{{ $establecimiento->nombre }}</option>@endforeach</select></label>
            <label>Número de lote<input name="lote" maxlength="100" value="{{ $filtros['lote'] ?? '' }}" class="block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
            <div class="flex flex-wrap items-end gap-3 sm:col-span-2 xl:col-span-4"><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 font-semibold text-white">Aplicar filtros</button><a href="{{ route('reportes.kardex.exportar', $filtros) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#0F6CBD] px-4 font-semibold text-[#0F6CBD]">Descargar CSV</a></div>
        </form>
    </section>
    <section class="mt-5 overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white p-5" tabindex="0" role="region" aria-label="Resultados del reporte">
        <h2 class="font-semibold">{{ $historico ? 'Saldos al cierre del día' : 'Movimientos' }}</h2>
        @if ($historico)
            <p class="mt-2 text-sm text-[#475569]">Los saldos se reconstruyen con los movimientos registrados hasta la fecha de corte e incluyen lotes vencidos. Un historial incompleto o un movimiento desconocido impide garantizar el saldo; revisa y concilia los registros.</p>
            @if ($descuadres)<p role="alert" class="mt-2 rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-800">Se detectaron diferencias entre el stock actual y los movimientos registrados. Algunas existencias podrían no aparecer en el histórico; concilia el inventario antes de usar estos saldos.</p>@endif
        @else
            <p class="mt-2 text-sm text-[#475569]">Cada traspaso genera una salida de origen y una entrada de destino.</p>
        @endif
        <table class="mt-4 w-full min-w-[850px] text-left text-sm">
            <thead class="bg-[#F8FAFC]"><tr>@if(! $historico)<th class="p-2">Fecha</th><th class="p-2">Movimiento</th>@endif<th class="p-2">Producto</th><th class="p-2">Lote y vencimiento</th><th class="p-2">Establecimiento / ubicación</th><th class="p-2">{{ $historico ? 'Saldo registrado' : 'Cantidad' }}</th>@if(! $historico)<th class="p-2">Responsable</th><th class="p-2">Referencia</th>@else<th class="p-2">Revisión</th>@endif</tr></thead>
            <tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($resultados as $fila)
                <tr>@if(! $historico)@php($detalle = json_decode($fila->correccion_detalle ?? '{}', true))@php($detalle = is_array($detalle) ? $detalle : [])<td class="p-2">{{ $fila->created_at }}</td><td class="p-2">{{ $fila->tipo === 'perdida_salida' ? 'Pérdida' : str_replace('_', ' ', $fila->tipo) }} @if(!empty($detalle['motivo']))<span class="block text-xs text-[#475569]">Justificación: {{ $detalle['motivo'] }}</span>@endif</td>@endif<td class="p-2">{{ $fila->producto }} {{ $fila->concentracion }}</td><td class="p-2">{{ $fila->numero_lote }}<span class="block text-xs text-[#475569]">Vence {{ $fila->fecha_vencimiento }}</span></td><td class="p-2">{{ $fila->establecimiento }} / {{ $fila->ubicacion }}</td><td class="p-2">{{ $historico ? $fila->saldo : $fila->cantidad }}</td>@if(! $historico)<td class="p-2">{{ $fila->usuario ?? 'No registrado' }}</td><td class="p-2">{{ $fila->referencia_tipo ? $fila->referencia_tipo.' #'.$fila->referencia_id : 'No registrada' }}</td>@else<td class="p-2">{{ $fila->desconocidos ? 'Revisar: movimientos desconocidos' : 'Según movimientos' }}</td>@endif</tr>
            @empty<tr><td colspan="8" class="p-4">No hay registros para los filtros seleccionados.</td></tr>@endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $resultados->links() }}</div>
    </section>
</x-app-layout>

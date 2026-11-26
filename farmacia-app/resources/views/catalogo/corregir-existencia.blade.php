<x-app-layout>
    <x-slot name="header"><a href="{{ route('existencias.index') }}" class="text-sm text-[#0F6CBD]">Volver a Existencias</a><h1 class="mt-3 text-2xl font-bold">Corregir stock</h1></x-slot>
    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="max-w-xl rounded-xl border border-[#CBD5E1] bg-white p-6">
        <p class="text-sm text-[#475569]">Producto: <strong>{{ $stock->producto }}</strong><br>Lote: <strong>{{ $stock->numero_lote }}</strong><br>Establecimiento: <strong>{{ $stock->establecimiento }}</strong><br>Ubicación: <strong>{{ $stock->ubicacion === 'BODEGA' ? 'Bodega' : 'Vitrina' }}</strong></p>
        <p class="mt-4 text-sm">Cantidad actual: <strong>{{ $stock->cantidad }}</strong></p>
        @if ($stock->controlado)
        <p role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-[#991B1B]">La corrección de medicamentos controlados requiere el flujo de autorización, que aún no está disponible.</p>
        @else
        <p class="mt-2 text-sm text-[#64748B]">El ajuste registrará el cambio, la justificación y el usuario. Puedes identificar una disminución como pérdida.</p>
        <form method="POST" action="{{ route('existencias.correct', [$stock->lote_id, $stock->establecimiento_id, $stock->ubicacion]) }}" class="mt-5 space-y-4">@csrf
            <input type="hidden" name="cantidad_anterior" value="{{ $stock->cantidad }}">
            <label class="block">Cantidad correcta <input type="text" inputmode="numeric" pattern="0|[1-9][0-9]*" maxlength="10" name="cantidad" required value="{{ old('cantidad') }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3"></label>
            <label class="block">Motivo de la corrección <textarea name="motivo" required maxlength="255" rows="3" class="mt-1 block w-full rounded-lg border border-[#CBD5E1] p-3">{{ old('motivo') }}</textarea></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="es_perdida" value="1" @checked(old('es_perdida'))> Registrar esta disminución como pérdida</label>
            <div class="flex flex-wrap gap-3"><a href="{{ route('existencias.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold">Cancelar</a><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white">Guardar corrección</button></div>
        </form>
        @endif
    </section>
    <section class="mt-5 max-w-xl rounded-xl border border-[#CBD5E1] bg-white p-6" aria-labelledby="historial-stock">
        <h2 id="historial-stock" class="font-semibold">Últimos movimientos de esta ubicación</h2>
        <ul class="mt-3 divide-y divide-[#E2E8F0]">
            @forelse ($history as $movement)
                @php($detail = json_decode($movement->details ?? '{}', true) ?: [])
                <li class="py-3 text-sm text-[#475569]"><p><strong>{{ match ($movement->tipo) { 'registro_inicial' => 'Registro inicial', 'correccion_entrada' => 'Corrección: aumento', 'correccion_salida' => 'Corrección: disminución', 'perdida_salida' => 'Pérdida', default => $movement->tipo } }}</strong> · {{ $movement->cantidad }} unidades</p><p>{{ $movement->created_at ?? 'Fecha no disponible' }} · {{ $movement->usuario ?? 'Usuario no disponible' }}</p>@if(!empty($detail['motivo']))<p>Motivo: {{ $detail['motivo'] }}</p>@endif</li>
            @empty
                <li class="py-3 text-sm text-[#64748B]">No hay movimientos registrados.</li>
            @endforelse
        </ul>
    </section>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver al inicio</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Libro de controlados</h1>
        <p class="mt-1 text-sm text-[#475569]">Consulta los movimientos registrados y su saldo resultante.</p>
    </x-slot>

    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif

    <div class="mb-5 rounded-lg bg-[#E6F1FB] p-4 text-sm text-[#0F172A]">Los registros no se editan ni se eliminan. Las correcciones se guardan como movimientos nuevos. Si no existe apertura, el primer saldo usa el stock global como referencia provisional.</div>
    @if (auth()->user()->role === \App\Enums\UserRole::QuimicoFarmaceutico && $sinApertura->isNotEmpty())
        <section class="mb-5 rounded-xl border border-[#CBD5E1] bg-white p-5"><h2 class="font-semibold">Registrar saldo inicial</h2><p class="mt-1 text-sm text-[#475569]">Confirma el stock global registrado antes de abrir el libro del producto.</p>
            <form method="POST" action="{{ route('controlados.apertura') }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                <label>Producto<select required name="producto_id" class="block rounded-lg border-[#94A3B8]">@foreach($sinApertura as $producto)<option value="{{ $producto->id }}">{{ $producto->nombre }}</option>@endforeach</select></label>
                <label>Saldo inicial<input required type="number" min="0" max="2147483647" name="saldo" class="block w-32 rounded-lg border-[#94A3B8]"></label>
                <label>Observación<input required maxlength="255" name="observacion" class="block rounded-lg border-[#94A3B8]"></label>
                <label>Contraseña<input required type="password" autocomplete="current-password" name="password" class="block rounded-lg border-[#94A3B8]"></label>
                <button class="rounded-lg bg-[#0F6CBD] px-4 py-2 font-semibold text-white">Registrar apertura</button>
            </form>
        </section>
    @endif
    @if ($aperturas->isNotEmpty())
        <section class="mb-5 rounded-xl border border-[#CBD5E1] bg-white p-5"><h2 class="font-semibold">Saldos iniciales registrados</h2><ul class="mt-2 space-y-1 text-sm">@foreach($aperturas as $apertura)<li>{{ $apertura->producto }}: {{ $apertura->saldo_inicial }} · {{ $apertura->responsable }} · {{ $apertura->fecha_hora }} · {{ $apertura->observacion }}</li>@endforeach</ul></section>
    @endif
    @include('controlados.alertas-libro')
    @if (($descuadres ?? collect())->isNotEmpty())
        <section aria-labelledby="descuadres-titulo" class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5">
            <h2 id="descuadres-titulo" class="font-semibold text-amber-950">Diferencias entre libro y stock</h2>
            <p class="mt-1 text-sm text-amber-950">Compara el último saldo del libro con el stock global actual. Una recepción posterior también puede causar esta diferencia; requiere revisión.</p>
            <ul class="mt-3 space-y-4 text-sm text-amber-950">@foreach ($descuadres as $descuadre)<li><strong>{{ $descuadre->producto }}:</strong> libro {{ $descuadre->saldo_libro }} · stock {{ $descuadre->stock_actual }}
                <details class="mt-2"><summary class="cursor-pointer font-semibold text-[#0F6CBD]">Conciliar diferencia</summary><p class="mt-2">El ajuste corresponde al saldo global del producto; el lote y la remesa seleccionados son referencias y no demuestran por sí solos la causa. Revisa todos los movimientos antes de continuar.</p>
                    <form method="POST" action="{{ route('controlados.conciliar') }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                        <input type="hidden" name="producto_id" value="{{ $descuadre->producto_id }}"><input type="hidden" name="saldo_esperado" value="{{ $descuadre->saldo_libro }}"><input type="hidden" name="stock_esperado" value="{{ $descuadre->stock_actual }}">
                        <label>Lote de referencia<select name="lote_id" required class="block rounded-lg border-[#94A3B8]"><option value="">Selecciona un lote</option>@foreach($lotesConciliables->get($descuadre->producto_id, collect()) as $lote)<option value="{{ $lote->id }}">{{ $lote->numero_lote }}</option>@endforeach</select></label>
                        <label>Remesa revisada (opcional)<select name="remesa_detalle_id" class="block rounded-lg border-[#94A3B8]"><option value="">Sin referencia</option>@foreach($remesasConciliables->get($descuadre->producto_id, collect()) as $remesa)<option value="{{ $remesa->id }}">{{ $remesa->guia_despacho }} · lote {{ $remesa->numero_lote }}</option>@endforeach</select></label>
                        <label>Motivo<input required maxlength="255" name="motivo" class="block rounded-lg border-[#94A3B8]"></label>
                        <label>Contraseña<input required type="password" autocomplete="current-password" name="password" class="block rounded-lg border-[#94A3B8]"></label>
                        <button class="min-h-11 rounded-lg bg-[#0F6CBD] px-4 font-semibold text-white">Registrar conciliación</button>
                    </form>
                </details></li>@endforeach</ul>
        </section>
    @endif

    <section aria-labelledby="libro-titulo" class="overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0">
        <h2 id="libro-titulo" class="p-5 text-lg font-semibold text-[#0F172A]">Movimientos del libro</h2>
        <p class="px-5 text-sm text-[#475569] sm:hidden">Desliza la tabla horizontalmente para ver todas las columnas.</p>
        <table class="w-full min-w-[1000px] text-left text-sm"><thead class="bg-[#F8FAFC] text-[#334155]"><tr><th scope="col" class="p-3">Fecha y hora</th><th scope="col" class="p-3">Paciente</th><th scope="col" class="p-3">Receta</th><th scope="col" class="p-3">Producto</th><th scope="col" class="p-3">Lote</th><th scope="col" class="p-3">Cantidad</th><th scope="col" class="p-3">Saldo</th><th scope="col" class="p-3">Químico farmacéutico</th><th scope="col" class="p-3">Tipo</th>@if (auth()->user()->role === \App\Enums\UserRole::QuimicoFarmaceutico)<th scope="col" class="p-3">Acción</th>@endif</tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($registros as $registro)
                <tr><td class="p-3">{{ $registro->fecha_hora }}</td><td class="p-3">{{ $registro->paciente ?? '—' }}</td><td class="p-3">{{ $registro->receta ?? '—' }}</td><td class="p-3">{{ $registro->producto }}</td><td class="p-3">{{ $registro->numero_lote }}</td><td class="p-3">{{ $registro->cantidad }}</td><td class="p-3">{{ $registro->saldo_resultante }}</td><td class="p-3">{{ $registro->responsable }}</td><td class="p-3">{{ $registro->motivo_conciliacion ? 'Conciliación' : ($registro->tipo === 'CORRECCION' ? 'Corrección' : 'Salida') }}@if ($registro->unidosis_id)<span class="block text-xs text-[#475569]">Unidosis #{{ $registro->unidosis_id }}</span>@endif @if ($registro->corrige_id)<span class="block text-xs text-[#475569]">Corrige #{{ $registro->corrige_id }}</span>@endif @if ($registro->motivo_conciliacion)<span class="block text-xs text-[#475569]">{{ $registro->motivo_conciliacion }}@if($registro->guia_conciliacion) · Remesa {{ $registro->guia_conciliacion }}@endif</span>@endif</td>
                @if (auth()->user()->role === \App\Enums\UserRole::QuimicoFarmaceutico)<td class="p-3"><a class="inline-flex min-h-11 items-center font-semibold text-[#0F6CBD] underline" href="{{ route('controlados.correccion', $registro->id) }}">Registrar corrección<span class="sr-only"> del movimiento {{ $registro->id }}</span></a></td>@endif</tr>
            @empty<tr><td colspan="10" class="p-5 text-[#475569]">Aún no hay movimientos registrados en el libro.</td></tr>@endforelse
        </tbody></table>
        <div class="p-5">{{ $registros->links() }}</div>
    </section>
</x-app-layout>

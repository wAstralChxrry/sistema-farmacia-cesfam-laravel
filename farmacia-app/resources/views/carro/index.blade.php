<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver al inicio</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Carro de Paro y unidosis</h1>
        <p class="mt-1 text-sm text-[#475569]">{{ $puedeGestionar ? 'Controla los insumos y registra la preparación de unidosis.' : 'Consulta los insumos y las preparaciones registradas.' }}</p>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900"><p class="font-semibold">Revisa los datos ingresados</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if (session('status'))
        <div role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">{{ session('status') }}</div>
    @endif
    @if (session('rotulos'))
        <div class="mb-5 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm"><p class="font-semibold">Rótulos de la preparación</p><div class="mt-2 flex flex-wrap gap-3">@foreach (session('rotulos') as $id)<a href="{{ route('unidosis.rotulo', $id) }}" class="inline-flex min-h-11 items-center font-semibold text-[#0F6CBD] underline">Abrir rótulo {{ $loop->iteration }}</a>@endforeach</div></div>
    @endif

    @if ($pendientesControlados->isNotEmpty())
        <section aria-labelledby="pendientes-unidosis" class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5">
            <h2 id="pendientes-unidosis" class="text-lg font-semibold text-amber-950">Unidosis controladas pendientes</h2>
            <p class="mt-1 text-sm text-amber-950">El stock se confirma y descuenta cuando autoriza un químico farmacéutico.</p>
            @foreach ($pendientesControlados as $pendiente)
                <article class="mt-4 border-t border-amber-200 pt-4 text-sm">
                    <p class="font-semibold">{{ $pendiente->producto }} {{ $pendiente->concentracion }} · {{ $pendiente->cantidad }} unidades</p>
                    <p class="mt-1">{{ $pendiente->establecimiento }} · {{ $pendiente->ubicacion === 'BODEGA' ? 'Bodega' : 'Vitrina' }} · vence {{ $pendiente->fecha_vencimiento }}</p>
                    <p class="mt-1">Registrada por {{ $pendiente->responsable }} · {{ $pendiente->created_at }}</p>
                    @if (! $puedeGestionar)
                        <form action="{{ route('unidosis.autorizar', $pendiente->id) }}" method="POST" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                            <label>Contraseña del químico farmacéutico<input name="password" type="password" autocomplete="current-password" required class="mt-1 block min-h-11 rounded-lg border border-[#94A3B8] px-3"></label>
                            <button class="min-h-11 rounded-lg bg-[#0F6CBD] px-4 font-semibold text-white">Autorizar preparación</button>
                        </form>
                    @else
                        <form action="{{ route('unidosis.cancelar', $pendiente->id) }}" method="POST" class="mt-3">@csrf<button class="min-h-11 rounded-lg border border-[#9A3412] px-4 font-semibold text-[#9A3412]">Cancelar solicitud</button></form>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    <div class="grid gap-3 md:grid-cols-3" aria-label="Resumen del carro">
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-4"><p class="text-sm text-[#475569]">Insumos en el carro</p><p class="mt-1 text-2xl font-bold">{{ $resumen['total'] }}</p></div>
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-4"><p class="text-sm text-[#475569]">Con alerta</p><p class="mt-1 text-2xl font-bold">{{ $resumen['alerta'] }}</p><p class="text-xs text-[#475569]">Bajo mínimo, por vencer o vencidos</p></div>
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-4"><p class="text-sm text-[#475569]">Vencen en 30 días</p><p class="mt-1 text-2xl font-bold">{{ $resumen['vencimiento'] }}</p><p class="text-xs text-[#475569]">Incluye vencidos</p></div>
    </div>

    <section aria-labelledby="insumos-titulo" class="mt-5 rounded-xl border border-[#CBD5E1] bg-white">
        <div class="p-5"><h2 id="insumos-titulo" class="text-lg font-semibold">Insumos de los carros</h2>
            <form method="GET" action="{{ route('carro.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
                <label class="min-w-48 flex-1 text-sm">Buscar por nombre<input name="buscar" value="{{ $filters['buscar'] ?? '' }}" maxlength="120" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <label class="text-sm">Carro<select name="carro" class="mt-1 block min-h-11 rounded-lg border border-[#94A3B8] px-3">@foreach (['todos'=>'Todos','PARO'=>'Carro de Paro','TRATAMIENTO'=>'Carro de tratamiento'] as $value => $label)<option value="{{ $value }}" @selected(($filters['carro'] ?? 'todos') === $value)>{{ $label }}</option>@endforeach</select></label>
                <label class="text-sm">Estado<select name="estado" class="mt-1 block min-h-11 rounded-lg border border-[#94A3B8] px-3">@foreach (['todos'=>'Todos','bajo'=>'Bajo mínimo','por_vencer'=>'Por vencer','vencido'=>'Vencido','vigente'=>'Vigente'] as $value => $label)<option value="{{ $value }}" @selected(($filters['estado'] ?? 'todos') === $value)>{{ $label }}</option>@endforeach</select></label>
                <button class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 font-semibold text-[#0F6CBD]">Buscar</button>
            </form>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Lista de insumos"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th scope="col" class="p-3">Insumo</th><th scope="col" class="p-3">Carro</th><th scope="col" class="p-3">Cantidad actual</th><th scope="col" class="p-3">Mínimo del producto</th><th scope="col" class="p-3">Vencimiento</th><th scope="col" class="p-3">Estado</th>@if ($puedeGestionar)<th scope="col" class="p-3">Reposición</th>@endif</tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($insumos as $insumo)
                <tr><td class="p-3 font-medium">{{ $insumo->nombre }}<span class="block text-xs font-normal text-[#475569]">{{ $insumo->numero_lote ? 'Lote '.$insumo->numero_lote.' · '.$insumo->establecimiento : 'Registro anterior sin lote vinculado' }}</span></td><td class="p-3">{{ $insumo->tipo_carro === 'TRATAMIENTO' ? 'Tratamiento' : 'Paro' }}</td><td class="p-3">{{ $insumo->cantidad_actual }}</td><td class="p-3">{{ $insumo->minimo_grupo ?? $insumo->cantidad_minima }}@if ($insumo->grupo_id)<span class="block text-xs text-[#475569]">Disponibles entre lotes: {{ $insumo->disponible_grupo }}</span>@endif</td><td class="p-3">{{ $insumo->fecha_vencimiento }}</td><td class="p-3">
                    @if ((int) $insumo->cantidad_actual === 0)<span class="block text-[#475569]">Sin existencias</span>@elseif ($insumo->fecha_vencimiento < today()->toDateString())<span class="block font-semibold text-red-800">Vencido</span>@elseif ($insumo->fecha_vencimiento <= today()->addDays(30)->toDateString())<span class="block font-semibold text-amber-800">Por vencer</span>@endif
                    @if (($insumo->disponible_grupo ?? $insumo->cantidad_actual) < ($insumo->minimo_grupo ?? $insumo->cantidad_minima))<span class="block font-semibold text-amber-800">Bajo mínimo</span>@endif
                    @if ($insumo->cantidad_actual > 0 && $insumo->fecha_vencimiento > today()->addDays(30)->toDateString() && ($insumo->disponible_grupo ?? $insumo->cantidad_actual) >= ($insumo->minimo_grupo ?? $insumo->cantidad_minima))<span class="text-green-800">Vigente</span>@endif
                </td>@if ($puedeGestionar)<td class="p-3"><p class="text-xs text-[#475569]">Repón mediante un traspaso desde inventario.</p><details class="mt-3"><summary class="cursor-pointer font-semibold text-[#0F6CBD]">Ajustar cantidad <span class="sr-only">{{ $insumo->nombre }}</span></summary><form action="{{ route('carro.ajustar', $insumo->id) }}" method="POST" class="mt-2 space-y-2">@csrf<input type="hidden" name="cantidad_anterior" value="{{ $insumo->cantidad_actual }}"><label class="block">Cantidad real<input type="number" name="cantidad_actual" min="0" max="2147483647" required class="block min-h-11 w-28 rounded-lg border border-[#94A3B8] px-2"></label><label class="block">Motivo<input type="text" name="motivo" maxlength="255" required class="block min-h-11 w-48 rounded-lg border border-[#94A3B8] px-2"></label><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-3 font-semibold text-white">Guardar ajuste</button></form></details><details class="mt-3"><summary class="cursor-pointer font-semibold text-[#0F6CBD]">Editar datos <span class="sr-only">{{ $insumo->nombre }}</span></summary><form action="{{ route('carro.actualizar', $insumo->id) }}" method="POST" class="mt-2 space-y-2">@csrf @method('PUT')<label class="block">Nombre<input type="text" name="nombre" value="{{ $insumo->nombre }}" maxlength="120" required class="block min-h-11 w-48 rounded-lg border border-[#94A3B8] px-2"></label><label class="block">Cantidad mínima<input type="number" name="cantidad_minima" value="{{ $insumo->minimo_grupo ?? $insumo->cantidad_minima }}" min="0" max="2147483647" required class="block min-h-11 w-28 rounded-lg border border-[#94A3B8] px-2"></label><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-3 font-semibold text-white">Guardar datos</button></form></details></td>@endif</tr>
            @empty<tr><td colspan="{{ $puedeGestionar ? 7 : 6 }}" class="p-5 text-[#475569]">No hay insumos para mostrar.</td></tr>@endforelse
        </tbody></table></div><div class="p-5">{{ $insumos->links() }}</div>
    </section>

    @if ($puedeGestionar)
        <section aria-labelledby="nuevo-insumo" class="mt-5 rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="nuevo-insumo" class="text-lg font-semibold">Agregar insumo desde inventario</h2><p class="mt-1 text-sm text-[#475569]">Se descuenta de la ubicación seleccionada, usando primero los lotes vigentes que vencen antes. Los productos controlados no están habilitados para este traslado. El mínimo se evalúa para el total vigente del producto en ese carro y establecimiento; si ya existe, conserva su mínimo actual.</p>
            <form method="POST" action="{{ route('carro.crear') }}" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-4">@csrf
                <input type="hidden" name="solicitud_id" value="{{ old('solicitud_id', (string) \Illuminate\Support\Str::uuid()) }}">
                <label class="text-sm">Carro<select name="tipo_carro" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="PARO">Carro de Paro</option><option value="TRATAMIENTO">Carro de tratamiento</option></select></label>
                <label class="text-sm">Producto<select name="producto_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un producto</option>@foreach ($productos->where('controlado', false) as $producto)<option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
                <label class="text-sm">Establecimiento<select name="establecimiento_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}" @selected(old('establecimiento_id') == $establecimiento->id)>{{ $establecimiento->nombre }}</option>@endforeach</select></label>
                <label class="text-sm">Ubicación de origen<select name="ubicacion" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="BODEGA">Bodega</option><option value="VITRINA">Vitrina</option></select></label>
                <label class="text-sm">Cantidad a trasladar<input type="number" name="cantidad" required min="1" max="2147483647" value="{{ old('cantidad') }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <label class="text-sm">Mínimo para producto nuevo en el carro<input type="number" name="cantidad_minima" required min="0" max="2147483647" value="{{ old('cantidad_minima') }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <div class="md:col-span-2 xl:col-span-4"><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 font-semibold text-white">Trasladar al carro</button></div>
            </form>
        </section>
        <section aria-labelledby="preparar-titulo" class="mt-5 rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="preparar-titulo" class="text-lg font-semibold">Preparar unidosis</h2><p class="mt-1 text-sm text-[#475569]">Se usan lotes vigentes por orden de vencimiento. La fecha del rótulo no puede superar la del lote. Los medicamentos controlados requieren autorización farmacéutica.</p>
            <form method="POST" action="{{ route('unidosis.preparar') }}" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">@csrf
                <input type="hidden" name="solicitud_id" value="{{ old('solicitud_id', (string) \Illuminate\Support\Str::uuid()) }}">
                <label class="text-sm">Producto<select name="producto_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un producto</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->nombre }} {{ $producto->concentracion }} {{ $producto->forma_farmaceutica }}{{ $producto->controlado ? ' · Controlado' : '' }}</option>@endforeach</select></label>
                <label class="text-sm">Establecimiento<select name="establecimiento_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un establecimiento</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}">{{ $establecimiento->nombre }}</option>@endforeach</select></label>
                <label class="text-sm">Ubicación<select name="ubicacion" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="VITRINA">Vitrina</option><option value="BODEGA">Bodega</option></select></label>
                <label class="text-sm">Cantidad<input type="number" name="cantidad" required min="1" max="2147483647" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <label class="text-sm">Vencimiento de la preparación<input type="date" name="fecha_vencimiento" required min="{{ today()->toDateString() }}" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                <div class="flex items-end"><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 font-semibold text-white">Registrar preparación</button></div>
            </form>
        </section>
    @endif

    <section aria-labelledby="unidosis-titulo" class="mt-5 overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0">
        <h2 id="unidosis-titulo" class="p-5 text-lg font-semibold">Preparaciones de unidosis</h2>
        <table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th scope="col" class="p-3">Código</th><th scope="col" class="p-3">Producto</th><th scope="col" class="p-3">Lote</th><th scope="col" class="p-3">Cantidad</th><th scope="col" class="p-3">Preparación</th><th scope="col" class="p-3">Vencimiento</th><th scope="col" class="p-3">Responsable</th><th scope="col" class="p-3">Rótulo</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($preparaciones as $preparacion)<tr><td class="p-3">{{ $preparacion->rotulo_codigo }}</td><td class="p-3">{{ $preparacion->producto }} {{ $preparacion->concentracion }}</td><td class="p-3">{{ $preparacion->numero_lote }}</td><td class="p-3">{{ $preparacion->cantidad }}</td><td class="p-3">{{ $preparacion->fecha_preparacion }}</td><td class="p-3">{{ $preparacion->fecha_vencimiento }}</td><td class="p-3">{{ $preparacion->responsable }}</td><td class="p-3"><a href="{{ route('unidosis.rotulo', $preparacion->id) }}" class="inline-flex min-h-11 items-center font-semibold text-[#0F6CBD] underline">Ver rótulo<span class="sr-only"> {{ $preparacion->rotulo_codigo }}</span></a></td></tr>@empty<tr><td colspan="8" class="p-5 text-[#475569]">Aún no hay preparaciones registradas.</td></tr>@endforelse
        </tbody></table><div class="p-5">{{ $preparaciones->links() }}</div>
    </section>
</x-app-layout>

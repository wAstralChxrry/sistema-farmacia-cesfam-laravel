<x-app-layout>
    <x-slot name="header"><h1 class="text-2xl font-bold">Revisar existencias por lote</h1><p class="mt-1 text-sm text-[#475569]">Consulta existencias y vencimientos por establecimiento y ubicación.</p><a href="{{ route('inventario.fisico.index') }}" class="mt-2 inline-block text-sm font-semibold text-[#0F6CBD] underline">Ir a inventario físico</a></x-slot>
    @if (session('status'))<div role="status" class="mb-4 rounded-lg bg-green-50 p-4 text-green-900">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="rounded-xl border border-[#CBD5E1] bg-white p-5">
        <h2 class="font-semibold">Buscar inventario</h2>
        <form method="GET" action="{{ route('inventario.index') }}" class="mt-4 flex flex-wrap items-end gap-4">
            <label class="min-w-48 flex-1">Producto <select name="producto_id" class="block min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3"><option value="">Todos los productos</option>@foreach ($products as $product)<option value="{{ $product->id }}" @selected(($filters['producto_id'] ?? '') == $product->id)>{{ $product->nombre }} {{ $product->forma_farmaceutica }} {{ $product->concentracion }}</option>@endforeach</select></label>
            <label class="min-w-48 flex-1">Establecimiento <select name="establecimiento_id" class="block min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3"><option value="">Todos los establecimientos</option>@foreach ($sites as $site)<option value="{{ $site->id }}" @selected(($filters['establecimiento_id'] ?? '') == $site->id)>{{ $site->nombre }}</option>@endforeach</select></label>
            <label class="min-w-48 flex-1">Estado <select name="estado" class="block min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3"><option value="vigentes" @selected(! $vencidos)>Disponibles por vencimiento</option><option value="vencidos" @selected($vencidos)>Vencidos apartados</option></select></label>
            <button class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 font-semibold text-white">Buscar</button>
        </form>
        @if (! empty($filters['producto_id']) && ! empty($filters['establecimiento_id']))
            @foreach (['BODEGA' => 'Bodega', 'VITRINA' => 'Vitrina'] as $ubicacion => $label)
                <p class="mt-3 text-sm">Propuesta FEFO en {{ mb_strtolower($label) }}:
                    @if ($propuestas[$ubicacion])<strong>{{ $propuestas[$ubicacion]->numero_lote }}</strong>, vence el {{ $propuestas[$ubicacion]->fecha_vencimiento }} ({{ $propuestas[$ubicacion]->cantidad }} disponibles).
                    @else No hay lotes vigentes con stock. @endif
                </p>
            @endforeach
        @else <p class="mt-4 text-sm text-[#475569]">Selecciona un producto y un establecimiento para consultar las propuestas FEFO.</p> @endif
    </section>
    <section class="mt-5 overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0" role="region" aria-label="Resumen por producto">
        <h2 class="p-4 font-semibold">Resumen por producto</h2>
        <p class="px-4 text-sm text-[#475569]">Los totales excluyen los lotes vencidos y los productos inactivos. Consulta los vencidos en el filtro de estado.</p>
        <table class="mt-3 w-full min-w-[600px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th class="p-3">Producto</th><th class="p-3">Categoría</th><th class="p-3">Bodega</th><th class="p-3">Vitrina</th><th class="p-3">Mínimo</th><th class="p-3">Lotes</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
        @forelse ($totales as $total)<tr><td class="p-3">{{ $total->nombre }}</td><td class="p-3">{{ $total->categoria }}</td><td class="p-3">{{ $total->bodega }}</td><td class="p-3">{{ $total->vitrina }}</td><td class="p-3">{{ $total->stock_minimo }}</td><td class="p-3">{{ $total->lotes }}</td></tr>@empty<tr><td colspan="6" class="p-4">No hay productos para los filtros seleccionados.</td></tr>@endforelse
        </tbody></table><div class="p-4">{{ $totales->links() }}</div>
    </section>
    <section class="mt-5 overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0" role="region" aria-label="Inventario por lote">
        <h2 class="p-4 font-semibold">{{ $vencidos ? 'Lotes vencidos apartados' : 'Existencias vigentes por lote' }}</h2>
        <p class="px-4 text-sm text-[#475569]">{{ $vencidos ? 'Se conservan para control y trazabilidad; no están disponibles para traspaso ni dispensación.' : 'Ordenadas por fecha de vencimiento.' }}</p>
        <table class="mt-3 w-full min-w-[850px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th class="p-3">Producto</th><th class="p-3">Lote</th><th class="p-3">Vencimiento</th><th class="p-3">Establecimiento</th><th class="p-3">Ubicación</th><th class="p-3">Stock</th><th class="p-3">Traspaso a vitrina</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
        @forelse ($stocks as $stock)
            <tr><td class="p-3">{{ $stock->producto }} @if (! $stock->activo)<strong class="text-red-800">Inactivo</strong>@endif<span class="block text-xs text-[#475569]">{{ $stock->forma_farmaceutica }} {{ $stock->concentracion }}</span></td><td class="p-3">{{ $stock->numero_lote }}</td><td class="p-3">{{ $stock->fecha_vencimiento }} @if ($stock->fecha_vencimiento < today()->toDateString())<strong class="block text-red-800">Vencido</strong>@endif</td><td class="p-3">{{ $stock->establecimiento }}</td><td class="p-3">{{ $stock->ubicacion === 'BODEGA' ? 'Bodega' : 'Vitrina' }}</td><td class="p-3">{{ $stock->cantidad }}</td><td class="p-3">
                @if ($puedeTraspasar && $stock->activo && $stock->ubicacion === 'BODEGA' && $stock->cantidad > 0 && $stock->fecha_vencimiento >= today()->toDateString())
                    <form method="POST" action="{{ route('inventario.traspasar') }}" class="flex items-end gap-2">@csrf<input type="hidden" name="lote_id" value="{{ $stock->lote_id }}"><input type="hidden" name="establecimiento_id" value="{{ $stock->establecimiento_id }}"><label class="text-xs">Cantidad para {{ $stock->numero_lote }}<input name="cantidad" type="number" min="1" max="{{ $stock->cantidad }}" required class="block min-h-11 w-24 rounded-lg border border-[#CBD5E1] px-2"></label><button class="min-h-11 rounded-lg border border-[#0F6CBD] px-3 font-semibold text-[#0F6CBD]">Traspasar</button></form>
                @else <span class="text-[#475569]">No disponible</span> @endif
            </td></tr>
        @empty <tr><td colspan="7" class="p-4">No hay existencias para los filtros seleccionados.</td></tr> @endforelse
        </tbody></table><div class="p-4">{{ $stocks->links() }}</div>
    </section>
</x-app-layout>

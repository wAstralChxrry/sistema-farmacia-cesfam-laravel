<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold">Nueva recepción de remesa</h1></x-slot>
    <div class="mx-auto max-w-7xl space-y-5 p-6">
        <a class="text-[#0F6CBD] underline" href="{{ route('remesas.index') }}">Volver al historial</a>
        @if ($errors->any())<div role="alert" class="rounded bg-red-50 p-4 text-red-800"><p>Revisa los datos ingresados:</p><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('remesas.store') }}" x-data="{ detalles: {{ Illuminate\Support\Js::from(old('detalles', [['producto_id' => '', 'numero_lote' => '', 'fecha_vencimiento' => '', 'cantidad_despachada' => '', 'cantidad_recibida' => '', 'observacion' => '']])) }} }" class="space-y-5 rounded-lg bg-white p-5 shadow-sm">
            @csrf
            <div class="grid gap-4 md:grid-cols-3">
                <label>Guía de despacho <input class="mt-1 w-full rounded border-slate-300" name="guia_despacho" required maxlength="30" value="{{ old('guia_despacho') }}"></label>
                <label>Establecimiento <select class="mt-1 w-full rounded border-slate-300" name="establecimiento_id" required><option value="">Selecciona</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}" @selected(old('establecimiento_id') == $establecimiento->id)>{{ $establecimiento->nombre }}</option>@endforeach</select></label>
                <label>Fecha de recepción <input class="mt-1 w-full rounded border-slate-300" type="date" name="fecha_recepcion" required value="{{ old('fecha_recepcion', date('Y-m-d')) }}"></label>
            </div>
            <template x-for="(detalle, index) in detalles" :key="index"><fieldset class="grid gap-4 rounded border border-slate-200 p-4 md:grid-cols-3"><legend class="font-semibold" x-text="'Producto ' + (index + 1)"></legend>
                <label>Producto <select class="mt-1 w-full rounded border-slate-300" :name="`detalles[${index}][producto_id]`" x-model="detalle.producto_id" required><option value="">Selecciona</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
                <label>Número de lote <input class="mt-1 w-full rounded border-slate-300" :name="`detalles[${index}][numero_lote]`" x-model="detalle.numero_lote" required maxlength="100"></label>
                <label>Vencimiento <input class="mt-1 w-full rounded border-slate-300" type="date" :name="`detalles[${index}][fecha_vencimiento]`" x-model="detalle.fecha_vencimiento" required></label>
                <label>Cantidad despachada <input class="mt-1 w-full rounded border-slate-300" type="number" min="0" max="2147483647" :name="`detalles[${index}][cantidad_despachada]`" x-model="detalle.cantidad_despachada" required></label>
                <label>Cantidad recibida <input class="mt-1 w-full rounded border-slate-300" type="number" min="0" max="2147483647" :name="`detalles[${index}][cantidad_recibida]`" x-model="detalle.cantidad_recibida" required></label>
                <label>Observación si hay diferencia <input class="mt-1 w-full rounded border-slate-300" :name="`detalles[${index}][observacion]`" x-model="detalle.observacion" maxlength="255"></label>
                <button type="button" class="text-left text-red-700 underline" x-show="detalles.length > 1" @click="detalles.splice(index, 1)">Quitar producto</button>
            </fieldset></template>
            <div class="flex flex-wrap gap-3"><button type="button" class="rounded border border-[#0F6CBD] px-4 py-2 text-[#0F6CBD]" @click="detalles.push({producto_id:'', numero_lote:'', fecha_vencimiento:'', cantidad_despachada:'', cantidad_recibida:'', observacion:''})">Agregar producto</button><button class="rounded bg-[#0F6CBD] px-4 py-2 text-white" type="submit">Confirmar recepción</button></div>
        </form>
    </div>
</x-app-layout>

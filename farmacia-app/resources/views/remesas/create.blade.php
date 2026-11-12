<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-[#0F172A]">Nueva recepción de remesa</h1></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-1 py-2 sm:px-4">
        <a class="text-sm font-semibold text-[#0F6CBD] hover:underline" href="{{ route('remesas.index') }}">← Volver al historial</a>
        <p class="text-sm text-[#475569]">Ingresa los datos de la guía y compara lo despachado con lo que recibiste. Podrás revisar todo antes de confirmar.</p>
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><p class="font-semibold">Revisa los datos ingresados:</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('remesas.store') }}"
              x-data="{ guia: {{ Illuminate\Support\Js::from(old('guia_despacho', '')) }}, establecimiento: {{ Illuminate\Support\Js::from(old('establecimiento_id', '')) }}, fecha: {{ Illuminate\Support\Js::from(old('fecha_recepcion', date('Y-m-d'))) }}, establecimientos: {{ Illuminate\Support\Js::from($establecimientos->pluck('nombre', 'id')) }}, detalles: {{ Illuminate\Support\Js::from(old('detalles', [['producto_id' => '', 'numero_lote' => '', 'fecha_vencimiento' => '', 'cantidad_despachada' => '', 'cantidad_recibida' => '', 'observacion' => '']])) }}, productos: {{ Illuminate\Support\Js::from($productos->mapWithKeys(fn ($producto) => [$producto->id => trim($producto->nombre.' '.($producto->concentracion ?? ''))])) }}, revisando: false }"
              @submit.prevent="revisando ? $el.submit() : revisando = true" class="space-y-5">
            @csrf
            <section class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                <div><h2 class="font-semibold text-[#0F172A]">Datos de la recepción</h2><p class="mt-1 text-sm text-[#64748B]">Los campos son obligatorios, salvo que se indique lo contrario.</p></div>
                <div class="grid gap-4 md:grid-cols-3">
                    <label class="block text-sm font-medium text-[#334155]">Número de guía de despacho <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2 placeholder:text-[#64748B]" name="guia_despacho" x-model="guia" required maxlength="30" placeholder="Ej.: GUIA-001" value="{{ old('guia_despacho') }}"><span class="mt-1 block text-xs font-normal text-[#64748B]">Está en la guía que acompaña la entrega.</span></label>
                    <label class="block text-sm font-medium text-[#334155]">Establecimiento <select class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2" name="establecimiento_id" x-model="establecimiento" required><option value="">Selecciona el establecimiento</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}" @selected(old('establecimiento_id') == $establecimiento->id)>{{ $establecimiento->nombre }}</option>@endforeach</select></label>
                    <label class="block text-sm font-medium text-[#334155]">Fecha de recepción <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2" type="date" name="fecha_recepcion" x-model="fecha" required value="{{ old('fecha_recepcion', date('Y-m-d')) }}"><span class="mt-1 block text-xs font-normal text-[#64748B]">El día en que recibiste la remesa.</span></label>
                </div>
            </section>
            <section class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                <div><h2 class="font-semibold text-[#0F172A]">Productos de la guía</h2><p class="mt-1 text-sm text-[#64748B]">Agrega cada producto y lote por separado.</p></div>
                <template x-for="(detalle, index) in detalles" :key="index">
                    <fieldset class="grid gap-4 rounded-lg border border-[#CBD5E1] p-4 md:grid-cols-3">
                        <legend class="px-1 text-sm font-semibold text-[#0F172A]" x-text="'Producto ' + (index + 1)"></legend>
                        <label class="block text-sm font-medium text-[#334155]">Producto <select class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2" :name="`detalles[${index}][producto_id]`" x-model="detalle.producto_id" required><option value="">Selecciona un producto</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
                        <label class="block text-sm font-medium text-[#334155]">Número de lote <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2 placeholder:text-[#64748B]" :name="`detalles[${index}][numero_lote]`" x-model="detalle.numero_lote" placeholder="Ej.: LOTE-123" required maxlength="100"></label>
                        <label class="block text-sm font-medium text-[#334155]">Fecha de vencimiento <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2" type="date" :name="`detalles[${index}][fecha_vencimiento]`" x-model="detalle.fecha_vencimiento" required><span class="mt-1 block text-xs font-normal text-[#64748B]">Revisa la fecha en el envase.</span></label>
                        <label class="block text-sm font-medium text-[#334155]">Cantidad despachada <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2 placeholder:text-[#64748B]" type="number" min="0" max="2147483647" placeholder="Ej.: 100" :name="`detalles[${index}][cantidad_despachada]`" x-model="detalle.cantidad_despachada" required><span class="mt-1 block text-xs font-normal text-[#64748B]">Cantidad indicada en la guía.</span></label>
                        <label class="block text-sm font-medium text-[#334155]">Cantidad recibida <input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2 placeholder:text-[#64748B]" type="number" min="0" max="2147483647" placeholder="Ej.: 98" :name="`detalles[${index}][cantidad_recibida]`" x-model="detalle.cantidad_recibida" required><span class="mt-1 block text-xs font-normal text-[#64748B]">Cantidad que llegó físicamente.</span></label>
                        <label class="block text-sm font-medium text-[#334155]">Observación <span class="font-normal">(si hay diferencia)</span><input class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2 placeholder:text-[#64748B]" :name="`detalles[${index}][observacion]`" x-model="detalle.observacion" placeholder="Ej.: faltan 2 unidades" maxlength="255" :required="detalle.cantidad_despachada !== '' && detalle.cantidad_recibida !== '' && Number(detalle.cantidad_despachada) !== Number(detalle.cantidad_recibida)"><span x-cloak x-show="detalle.cantidad_despachada !== '' && detalle.cantidad_recibida !== '' && Number(detalle.cantidad_despachada) !== Number(detalle.cantidad_recibida)" class="mt-1 block text-xs font-medium text-amber-800">Las cantidades son distintas. Explica la diferencia.</span></label>
                        <button type="button" class="w-fit text-sm font-medium text-red-700 underline" x-show="detalles.length > 1" @click="detalles.splice(index, 1)">Quitar este producto</button>
                    </fieldset>
                </template>
                <button type="button" class="rounded-lg border border-[#0F6CBD] px-4 py-2 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB]" @click="detalles.push({producto_id:'', numero_lote:'', fecha_vencimiento:'', cantidad_despachada:'', cantidad_recibida:'', observacion:''})">+ Agregar otro producto o lote</button>
            </section>
            <div class="flex flex-wrap gap-3"><button class="rounded-lg bg-[#0F6CBD] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0B5595]" type="submit">Revisar recepción</button><a class="px-4 py-3 text-sm text-[#475569] underline" href="{{ route('remesas.index') }}">Cancelar</a></div>
            <div x-cloak x-show="revisando" @keydown.escape.window="revisando = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="revision-titulo">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl" @click.outside="revisando = false">
                    <h2 id="revision-titulo" class="text-lg font-semibold text-[#0F172A]">Revisa antes de confirmar</h2><p class="mt-2 text-sm text-[#475569]">Al confirmar, las cantidades recibidas se sumarán al stock de bodega.</p>
                    <p class="mt-4 text-sm"><strong>Guía:</strong> <span x-text="guia"></span></p>
                    <p class="mt-1 text-sm"><strong>Establecimiento:</strong> <span x-text="establecimientos[establecimiento]"></span></p>
                    <p class="mt-1 text-sm"><strong>Fecha de recepción:</strong> <span x-text="fecha"></span></p>
                    <div class="mt-4 space-y-3"><template x-for="(detalle, index) in detalles" :key="index"><div class="rounded-lg border border-[#CBD5E1] p-3 text-sm"><p class="font-semibold" x-text="productos[detalle.producto_id] || 'Producto'"></p><p>Lote: <span x-text="detalle.numero_lote"></span> · Vence: <span x-text="detalle.fecha_vencimiento"></span></p><p>Despachado: <span x-text="detalle.cantidad_despachada"></span> · Recibido: <span x-text="detalle.cantidad_recibida"></span></p><p x-show="detalle.observacion">Observación: <span x-text="detalle.observacion"></span></p></div></template></div>
                    <div class="mt-5 flex flex-wrap gap-3"><button type="button" class="rounded-lg border border-[#94A3B8] px-4 py-2 text-sm font-semibold" @click="revisando = false">Volver a editar</button><button type="submit" class="rounded-lg bg-[#0F6CBD] px-4 py-2 text-sm font-semibold text-white">Confirmar recepción</button></div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

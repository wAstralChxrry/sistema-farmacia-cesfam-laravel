<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver al inicio</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Dispensación en mostrador</h1>
        <p class="mt-1 text-sm text-[#475569]">Busca al paciente, revisa su receta y registra la entrega.</p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5">
        @if (session('status'))<div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Revisa los datos antes de continuar.</p>
                <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section aria-labelledby="paciente-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5"
            x-data="{ rut: {{ Illuminate\Support\Js::from(old('rut', $paciente?->rut ?? '')) }}, noEncontrado: {{ session('paciente_no_encontrado') || ($errors->any() && old('nombre')) ? 'true' : 'false' }}, cargando: false, error: '', async buscar(event) { this.cargando = true; this.error = ''; this.noEncontrado = false; document.querySelectorAll('[data-paciente-activo]').forEach(elemento => elemento.hidden = true); try { const response = await fetch(event.target.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': event.target.querySelector('[name=_token]').value, 'Content-Type': 'application/json' }, body: JSON.stringify({rut: this.rut}) }); const data = await response.json(); if (!response.ok) { this.error = data.message || 'No fue posible buscar el paciente.'; return; } window.location.reload(); } catch (_) { this.error = 'No fue posible buscar el paciente. Inténtalo nuevamente.'; } finally { this.cargando = false; } } }">
            <h2 id="paciente-titulo" class="text-lg font-semibold text-[#0F172A]">Paciente</h2>
            <p class="mt-1 text-sm text-[#475569]">Ingresa el RUT para consultar al paciente y sus cuotas del período actual.</p>
            <form method="POST" action="{{ route('mostrador.buscar') }}" @submit.prevent="buscar($event)" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <label for="rut-paciente" class="block w-full max-w-xs text-sm font-medium text-[#334155]">RUT del paciente
                    <input id="rut-paciente" name="rut" x-model="rut" value="{{ old('rut', $paciente?->rut ?? '') }}" data-rut-input required maxlength="12" autocomplete="off" placeholder="12.345.678-5" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3">
                </label>
                <button type="submit" :disabled="cargando" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white hover:bg-[#0B5595]" x-text="cargando ? 'Buscando…' : 'Buscar paciente'">Buscar paciente</button>
            </form>
            <p role="alert" class="mt-2 text-sm text-red-800" x-text="error"></p>
            @if ($paciente)
                <div data-paciente-activo class="mt-4 rounded-lg bg-[#F1F5F9] p-4 text-sm text-[#334155]" aria-live="polite">
                    <p class="font-semibold text-[#0F172A]">{{ $paciente->nombre }}</p>
                    <p class="mt-1">RUT: {{ $paciente->rut }}</p>
                </div>
            @endif
            <div x-show="noEncontrado" @if (! session('paciente_no_encontrado') && ! old('nombre')) x-cloak @endif class="mt-4 border-t border-[#CBD5E1] pt-4">
                <p role="status" class="text-sm text-[#475569]">No se encontró un paciente con ese RUT. Puedes registrarlo.</p>
                <form method="POST" action="{{ route('mostrador.paciente.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="rut" :value="rut" value="{{ old('rut') }}">
                    <label class="text-sm font-medium">Nombre completo<input name="nombre" value="{{ old('nombre') }}" required maxlength="100" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <label class="text-sm font-medium">Teléfono<input type="tel" name="telefono" value="{{ old('telefono') }}" data-phone-input autocomplete="tel" required maxlength="11" placeholder="9 1234 5678" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white sm:justify-self-start">Registrar paciente</button>
                </form>
            </div>
        </section>

        @if ($paciente)
          <div data-paciente-activo class="space-y-5">
            @if (auth()->user()->role !== \App\Enums\UserRole::Vendedor)
            <section class="rounded-xl border border-[#CBD5E1] bg-white p-5">
                <h2 class="text-lg font-semibold">Registrar receta</h2>
                <p class="mt-1 text-sm text-[#475569]">Registra los datos de la receta del paciente seleccionado. Después completa sus medicamentos.</p>
                <form method="POST" action="{{ route('mostrador.receta.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">
                    <label class="text-sm font-medium">Número<input name="numero" value="{{ old('numero') }}" required maxlength="30" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <label class="text-sm font-medium">Prescriptor<input name="prescriptor" value="{{ old('prescriptor') }}" required maxlength="100" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <label class="text-sm font-medium">Tipo<select name="tipo" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="ESTANDAR" @selected(old('tipo') === 'ESTANDAR')>Estándar</option><option value="RETENCION" @selected(old('tipo') === 'RETENCION')>Retención</option></select></label>
                    <label class="text-sm font-medium">Fecha de emisión<input type="date" name="fecha_emision" value="{{ old('fecha_emision') }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <label class="text-sm font-medium">Vigente hasta<input type="date" name="vigente_hasta" value="{{ old('vigente_hasta') }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                    <button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white sm:col-span-2 sm:justify-self-start">Guardar receta</button>
                </form>
            </section>
            @endif
            <section class="rounded-xl border border-[#CBD5E1] bg-white p-5" aria-label="Medicamentos prescritos">
                <h2 class="text-lg font-semibold">Medicamentos prescritos</h2>
                <p class="mt-1 text-sm text-[#475569]">El detalle debe coincidir con la receta antes de dispensar.</p>
                @foreach ($recetasDetalle as $receta)
                    <div class="mt-4 border-t border-[#CBD5E1] pt-4 text-sm">
                        <p class="font-semibold">Receta {{ $receta->numero }}</p>
                        @if ($receta->fecha_emision > today()->toDateString())<p class="mt-1 text-amber-800">Aún no vigente. No disponible para dispensación.</p>@elseif ($receta->vigente_hasta < today()->toDateString())<p class="mt-1 text-amber-800">Vencida. No disponible para dispensación.</p>@endif
                        @if ($detalleRecetas->has($receta->id))
                            <ul class="mt-2 list-disc pl-5">@foreach ($detalleRecetas[$receta->id] as $item)<li>{{ $item->nombre }} {{ $item->concentracion }} @if (! $item->activo)<span class="text-amber-800">(inactivo)</span>@endif</li>@endforeach</ul>
                        @endif
                        @if (auth()->user()->role !== \App\Enums\UserRole::Vendedor && ! $recetasConDispensacion->contains($receta->id))
                            <details class="mt-2" @if (! $detalleRecetas->has($receta->id)) open @endif>
                            <summary class="cursor-pointer font-semibold text-[#0F6CBD]">{{ $detalleRecetas->has($receta->id) ? 'Corregir detalle' : 'Registrar detalle' }}</summary>
                            <p class="mt-2">Selecciona todos los medicamentos que figuran en la receta. Al guardar se reemplaza el detalle anterior; solo se pueden seleccionar productos activos.</p>
                            @if ($detalleRecetas->get($receta->id, collect())->contains('activo', false))<p class="mt-2 font-semibold text-amber-800">Hay productos inactivos en el detalle actual. Para conservarlos, deben reactivarse antes de guardar.</p>@endif
                            <form method="POST" action="{{ route('mostrador.receta.productos', $receta->id) }}" class="mt-3 space-y-2">@csrf
                                <fieldset><legend class="font-medium">Medicamentos de la receta</legend>@foreach ($productos as $producto)<label class="mt-2 block"><input type="checkbox" name="productos[]" value="{{ $producto->id }}" @checked($detalleRecetas->get($receta->id, collect())->contains('producto_id', $producto->id))> {{ $producto->nombre }} {{ $producto->concentracion }}</label>@endforeach</fieldset>
                                <button class="min-h-11 rounded-lg bg-[#0F6CBD] px-4 font-semibold text-white">Guardar detalle</button>
                            </form>
                            </details>
                        @elseif (auth()->user()->role !== \App\Enums\UserRole::Vendedor)
                            <p class="mt-2">El detalle no se puede modificar porque la receta tiene dispensaciones registradas, incluidas las pendientes.</p>
                        @elseif (! $detalleRecetas->has($receta->id))
                            <p class="mt-2">Detalle pendiente. Solicita su registro a un técnico o químico farmacéutico.</p>
                        @endif
                    </div>
                @endforeach
            </section>
            <section aria-labelledby="cuotas-titulo" class="overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0">
                <div class="p-5"><h2 id="cuotas-titulo" class="text-lg font-semibold text-[#0F172A]">Programas y cuotas</h2><p class="mt-1 text-sm text-[#475569]">Consulta el saldo de cada producto antes de agregarlo.</p></div>
                <table class="w-full min-w-[580px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-[#334155]"><tr><th scope="col" class="p-3">Programa</th><th scope="col" class="p-3">Producto</th><th scope="col" class="p-3">Período</th><th scope="col" class="p-3">Cuota</th><th scope="col" class="p-3">Usada</th><th scope="col" class="p-3">Disponible</th></tr></thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($cuotas as $cuota)
                            <tr><td class="p-3">{{ $cuota->programa }}</td><td class="p-3">{{ $cuota->producto }}</td><td class="p-3">{{ $cuota->periodo }}</td><td class="p-3">{{ $cuota->cantidad_mensual }}</td><td class="p-3">{{ $cuota->cantidad_usada }}</td><td class="p-3 font-semibold">{{ max(0, $cuota->cantidad_mensual - $cuota->cantidad_usada) }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="p-4 text-[#475569]">No hay cuotas registradas para el período actual. Se necesita una cuota válida para dispensar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if (auth()->user()->role !== \App\Enums\UserRole::Vendedor)
                <details class="border-t border-[#CBD5E1] p-5">
                    <summary class="cursor-pointer font-semibold text-[#0F6CBD]">Registrar cuota mensual ficticia</summary>
                    <p class="mt-2 text-sm text-[#475569]">Registro manual para simulación; no verifica afiliación ni cuotas con una fuente externa. Una cuota ya registrada no se reemplaza desde aquí.</p>
                    @if ($programas->isEmpty())<p class="mt-2 text-sm text-amber-800">No hay programas habilitados para dispensación disponibles.</p>@endif
                    <form method="POST" action="{{ route('mostrador.cuota.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">
                        <label class="text-sm font-medium">Programa<select name="programa_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un programa</option>@foreach ($programas as $programa)<option value="{{ $programa->id }}" @selected(old('programa_id') == $programa->id)>{{ $programa->nombre }}</option>@endforeach</select></label>
                        <label class="text-sm font-medium">Producto<select name="producto_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un producto</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
                        <label class="text-sm font-medium">Período actual<input type="month" name="periodo" value="{{ now()->format('Y-m') }}" readonly required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                        <label class="text-sm font-medium">Cantidad mensual<input type="number" name="cantidad_mensual" min="0" max="2147483647" step="1" value="{{ old('cantidad_mensual') }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                        <button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white sm:col-span-2 sm:justify-self-start">Guardar cuota</button>
                    </form>
                </details>
                @endif
            </section>

            <form method="POST" action="{{ route('mostrador.store') }}" enctype="multipart/form-data" class="space-y-5"
                x-data="{
                    retiraTercero: {{ old('tercero.rut') ? 'true' : 'false' }},
                    lineas: {{ Illuminate\Support\Js::from(old('lineas', [['producto_id' => '', 'programa_id' => '', 'cantidad' => '']])) }},
                    productos: {{ Illuminate\Support\Js::from($productos) }},
                    cuotas: {{ Illuminate\Support\Js::from($cuotas) }},
                    propuestas: {{ Illuminate\Support\Js::from($propuestas) }},
                    establecimiento: {{ Illuminate\Support\Js::from(old('establecimiento_id', '')) }},
                    codigos: {}, avisos: {},
                    opciones(linea) { return this.cuotas.filter(c => String(c.producto_id) === String(linea.producto_id)); },
                    cuota(linea) { return this.opciones(linea).find(c => String(c.programa_id) === String(linea.programa_id)); },
                    lote(linea) { return this.propuestas.filter(p => String(p.producto_id) === String(linea.producto_id) && String(p.establecimiento_id) === String(this.establecimiento)).sort((a, b) => String(a.fecha_vencimiento).localeCompare(String(b.fecha_vencimiento)))[0]; },
                    buscarCodigo(i) { const codigo = String(this.codigos[i] || '').trim(); const producto = this.productos.find(p => String(p.codigo_barras) === codigo); if (!producto) { this.avisos[i] = 'No se encontró un producto con ese código.'; return; } this.lineas[i].producto_id = String(producto.id); this.lineas[i].programa_id = ''; this.avisos[i] = 'Producto encontrado: ' + producto.nombre; },
                    seleccionarProducto(i) { const producto = this.productos.find(p => String(p.id) === String(this.lineas[i].producto_id)); this.codigos[i] = producto ? producto.codigo_barras : ''; this.lineas[i].programa_id = ''; this.avisos[i] = ''; },
                    init() { this.lineas.forEach((linea, i) => { const producto = this.productos.find(p => String(p.id) === String(linea.producto_id)); if (producto) this.codigos[i] = producto.codigo_barras; }); },
                    nuevaLinea() { this.lineas.push({producto_id: '', programa_id: '', cantidad: ''}); },
                    quitar(i) { this.lineas.splice(i, 1); this.codigos = {}; this.avisos = {}; }
                }">
                @csrf
                <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">
                <input type="hidden" name="solicitud_id" value="{{ old('solicitud_id', $solicitudId) }}">

                <section aria-labelledby="receta-titulo" class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5">
                    <div><h2 id="receta-titulo" class="text-lg font-semibold text-[#0F172A]">Receta y establecimiento</h2><p class="mt-1 text-sm text-[#475569]">Selecciona la receta y el lugar desde donde se entregarán los medicamentos.</p></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label for="receta" class="block text-sm font-medium text-[#334155]">Receta
                            <select id="receta" name="receta_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3">
                                <option value="">Selecciona una receta</option>
                                @foreach ($recetas as $receta)<option value="{{ $receta->id }}" @selected(old('receta_id') == $receta->id)>{{ $receta->numero }} · {{ $receta->tipo === 'RETENCION' ? 'Retención' : 'Estándar' }} · Vigente hasta {{ $receta->vigente_hasta }}</option>@endforeach
                            </select>
                        </label>
                        <label for="establecimiento" class="block text-sm font-medium text-[#334155]">Establecimiento
                            <select id="establecimiento" name="establecimiento_id" x-model="establecimiento" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un establecimiento</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}">{{ $establecimiento->nombre }}</option>@endforeach</select>
                        </label>
                    </div>
                    @if ($recetas->isEmpty())<p class="text-sm text-[#475569]">El paciente no tiene recetas disponibles para seleccionar.</p>@endif
                </section>

                <section aria-labelledby="productos-titulo" class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5">
                    <div><h2 id="productos-titulo" class="text-lg font-semibold text-[#0F172A]">Medicamentos</h2><p class="mt-1 text-sm text-[#475569]">Busca cada producto por su código de barras o selecciónalo de la lista.</p></div>
                    <template x-for="(linea, index) in lineas" :key="index">
                        <fieldset class="space-y-4 rounded-lg border border-[#CBD5E1] p-4">
                            <legend class="px-1 text-sm font-semibold text-[#0F172A]" x-text="'Medicamento ' + (index + 1)"></legend>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block text-sm font-medium text-[#334155]">Código de barras
                                    <input type="text" x-model="codigos[index]" @keydown.enter.prevent="buscarCodigo(index)" maxlength="100" autocomplete="off" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3" :aria-describedby="'codigo-ayuda-' + index">
                                    <span class="mt-1 block text-xs font-normal text-[#475569]" :id="'codigo-ayuda-' + index">Escribe o escanea el código y pulsa Enter.</span>
                                    <span class="mt-1 block text-xs font-medium text-[#334155]" role="status" x-text="avisos[index]"></span>
                                </label>
                                <label class="block text-sm font-medium text-[#334155]">Producto
                                    <select :name="`lineas[${index}][producto_id]`" x-model="linea.producto_id" @change="seleccionarProducto(index)" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3">
                                        <option value="">Selecciona un producto</option>
                                        @foreach ($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->nombre }} {{ $producto->forma_farmaceutica }} {{ $producto->concentracion }}</option>@endforeach
                                    </select>
                                </label>
                                <label class="block text-sm font-medium text-[#334155]">Programa
                                    <select :name="`lineas[${index}][programa_id]`" x-model="linea.programa_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona un programa</option><template x-for="opcion in opciones(linea)" :key="opcion.programa_id"><option :value="String(opcion.programa_id)" x-text="opcion.programa"></option></template></select>
                                    <span x-show="linea.producto_id && opciones(linea).length === 0" x-cloak class="mt-1 block text-xs text-amber-800">Este producto no tiene una cuota registrada para el período actual.</span>
                                </label>
                                <label class="block text-sm font-medium text-[#334155]">Cantidad
                                    <input type="number" min="1" step="1" required :name="`lineas[${index}][cantidad]`" x-model="linea.cantidad" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3">
                                    <span x-show="cuota(linea)" x-cloak class="mt-1 block text-xs font-normal text-[#475569]" x-text="cuota(linea) ? 'Cuota disponible: ' + Math.max(0, Number(cuota(linea).cantidad_mensual) - Number(cuota(linea).cantidad_usada)) : ''"></span>
                                    <span x-show="cuota(linea) && Number(linea.cantidad) > Math.max(0, Number(cuota(linea).cantidad_mensual) - Number(cuota(linea).cantidad_usada))" x-cloak class="mt-1 block text-xs font-medium text-amber-800">La cantidad supera la cuota. Debes justificarla y quedará pendiente de autorización.</span>
                                </label>
                            </div>
                            <div x-show="linea.producto_id && establecimiento" x-cloak class="rounded-lg bg-[#F8FAFC] p-3 text-sm text-[#334155]">
                                <p class="font-semibold">Lote propuesto por FEFO</p>
                                <p class="mt-1" x-text="lote(linea) ? lote(linea).numero_lote + ' · Vence: ' + lote(linea).fecha_vencimiento + ' · ' + (lote(linea).ubicacion === 'BODEGA' ? 'Bodega' : 'Vitrina') + ' · Stock: ' + lote(linea).cantidad : 'No hay stock vigente en este establecimiento.'"></p>
                                <p class="mt-1 text-xs text-[#475569]">La disponibilidad se vuelve a comprobar al confirmar y la cantidad puede repartirse entre lotes.</p>
                            </div>
                            <button type="button" x-show="lineas.length > 1" @click="quitar(index)" class="min-h-11 text-sm font-semibold text-red-700 underline">Quitar medicamento</button>
                        </fieldset>
                    </template>
                    <button type="button" @click="nuevaLinea()" class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB]">Agregar medicamento</button>
                </section>

                @if (auth()->user()->role === \App\Enums\UserRole::TecnicoFarmacia)
                <section class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5">
                    <h2 class="text-lg font-semibold">¿Retira otra persona?</h2>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="retiraTercero"> Sí, registrar a quien retira por el paciente</label>
                    <div x-show="retiraTercero" x-cloak class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm">RUT de quien retira<input name="tercero[rut]" value="{{ old('tercero.rut') }}" :disabled="!retiraTercero" :required="retiraTercero" maxlength="12" placeholder="Ejemplo: 12.345.678-5" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                        <label class="text-sm">Nombre completo<input name="tercero[nombre]" value="{{ old('tercero.nombre') }}" :disabled="!retiraTercero" :required="retiraTercero" maxlength="100" placeholder="Escribe el nombre de quien retira" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                        <label class="text-sm">Relación con el paciente<input name="tercero[relacion]" value="{{ old('tercero.relacion') }}" :disabled="!retiraTercero" :required="retiraTercero" maxlength="40" placeholder="Por ejemplo, familiar o cuidador" class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"></label>
                        <label class="text-sm">Documento de respaldo<input type="file" name="tercero[documento]" :disabled="!retiraTercero" accept=".pdf,.png,application/pdf,image/png" class="mt-1 block w-full text-sm"><span class="mt-1 block text-xs text-[#475569]">Obligatorio para recetas de retención. PDF o PNG, máximo 5 MB.</span></label>
                    </div>
                </section>
                @endif
                <section aria-labelledby="confirmar-titulo" class="space-y-4 rounded-xl border border-[#CBD5E1] bg-white p-5">
                    <div><h2 id="confirmar-titulo" class="text-lg font-semibold text-[#0F172A]">Revisión de la entrega</h2><p class="mt-1 text-sm text-[#475569]">Si se supera una cuota, explica el motivo. Una receta de retención o un medicamento controlado requerirá autorización antes de entregar.</p></div>
                    <label for="justificacion" class="block text-sm font-medium text-[#334155]">Justificación por exceso de cuota <span class="font-normal">(si corresponde)</span>
                        <textarea id="justificacion" name="justificacion_cuota" maxlength="255" rows="3" class="mt-1 block w-full rounded-lg border border-[#94A3B8] px-3 py-2">{{ old('justificacion_cuota') }}</textarea>
                    </label>
                    <p class="text-sm text-[#475569]">Las entregas con gratuidad tienen total $0. La boleta se informará según el estado de la integración de pruebas.</p>
                    <button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white hover:bg-[#0B5595]">Registrar dispensación</button>
                </section>
            </form>
          </div>
        @endif
    </div>
</x-app-layout>

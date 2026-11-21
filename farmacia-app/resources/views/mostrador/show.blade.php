<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('mostrador.index') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver al mostrador</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Dispensación #{{ $dispensacion->id }}</h1>
        <p class="mt-1 text-sm text-[#475569]">Consulta el estado y el detalle de esta dispensación.</p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5">
        @if (session('status'))<div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif
        @if ($dispensacion->estado === 'PENDIENTE_AUTORIZACION')
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                <p class="font-semibold">Pendiente de autorización</p>
                <p class="mt-1">La dispensación aún no está confirmada. No se ha descontado stock ni emitido un comprobante.</p>
            </div>
        @elseif ($dispensacion->estado === 'CONFIRMADA')
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">
                <p class="font-semibold">Dispensación confirmada</p>
                <p class="mt-1">Se registró la entrega y se actualizó el stock.</p>
            </div>
        @else
            <div role="status" class="rounded-lg border border-[#CBD5E1] bg-white p-4 text-sm text-[#334155]">Estado: {{ $dispensacion->estado }}</div>
        @endif

        <section aria-labelledby="datos-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="datos-titulo" class="text-lg font-semibold text-[#0F172A]">Datos de la atención</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[#475569]">Paciente</dt><dd class="mt-1 font-semibold text-[#0F172A]">{{ $dispensacion->paciente }}</dd></div>
                <div><dt class="text-[#475569]">RUT</dt><dd class="mt-1 font-semibold text-[#0F172A]">{{ $dispensacion->rut }}</dd></div>
                <div><dt class="text-[#475569]">Receta</dt><dd class="mt-1 font-semibold text-[#0F172A]">{{ $dispensacion->receta }} · {{ $dispensacion->tipo_receta === 'RETENCION' ? 'Retención' : 'Estándar' }}</dd></div>
                <div><dt class="text-[#475569]">Fecha y hora</dt><dd class="mt-1 font-semibold text-[#0F172A]">{{ $dispensacion->fecha_hora }}</dd></div>
                @if ($dispensacion->justificacion_cuota)<div class="sm:col-span-2"><dt class="text-[#475569]">Justificación por exceso de cuota</dt><dd class="mt-1 text-[#0F172A]">{{ $dispensacion->justificacion_cuota }}</dd></div>@endif
            </dl>
        </section>

        @if ($tercero)
        <section class="rounded-xl border border-[#CBD5E1] bg-white p-5"><h2 class="font-semibold">Persona que retira</h2><p class="mt-2 text-sm">{{ $tercero->nombre }} · {{ $tercero->rut }} · {{ $tercero->relacion }}</p>@if ($dispensacion->estado === 'PENDIENTE_AUTORIZACION')<p class="mt-2 text-sm">Datos registrados para el retiro; la entrega aún espera autorización.</p>@endif @if ($tercero->documento_ruta)<a href="{{ route('mostrador.tercero.documento', $dispensacion->id) }}" class="mt-2 inline-block text-sm font-semibold text-[#0F6CBD] underline">Descargar documento de respaldo</a>@endif</section>
        @endif
        <section aria-labelledby="detalle-titulo" class="overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0">
            <h2 id="detalle-titulo" class="p-5 text-lg font-semibold text-[#0F172A]">Medicamentos registrados</h2>
            @if ($dispensacion->estado === 'PENDIENTE_AUTORIZACION')<p class="px-5 text-sm text-[#475569]">Los lotes son propuestas y no están reservados; se deben verificar nuevamente al autorizar.</p>@endif
            <table class="w-full min-w-[500px] text-left text-sm">
                <thead class="bg-[#F8FAFC] text-[#334155]"><tr><th scope="col" class="p-3">Producto</th><th scope="col" class="p-3">Lote</th><th scope="col" class="p-3">Cantidad</th><th scope="col" class="p-3">Valor unitario</th></tr></thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($detalles as $detalle)
                        <tr><td class="p-3">{{ $detalle->producto }}</td><td class="p-3">{{ $detalle->numero_lote ?? 'Por asignar' }}</td><td class="p-3">{{ $detalle->cantidad }}</td><td class="p-3">${{ number_format((float) $detalle->valor_unitario, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-[#475569]">Aún no hay detalles disponibles.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="p-5 text-right text-sm font-semibold text-[#0F172A]">Total: ${{ number_format((float) $dispensacion->total, 0, ',', '.') }}</p>
        </section>

        <section aria-labelledby="comprobante-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="comprobante-titulo" class="text-lg font-semibold text-[#0F172A]">Comprobante simulado</h2>
            @if ($boleta)
                <p class="mt-2 text-sm text-[#334155]">Folio registrado: <strong>{{ $boleta }}</strong></p>
                <p class="mt-1 text-sm text-[#475569]">Documento de simulación; no es una boleta electrónica tributaria.</p>
                <a href="{{ route('mostrador.imprimir', $dispensacion->id) }}" target="_blank" rel="noopener" class="mt-4 inline-flex min-h-14 items-center rounded-lg bg-[#0F6CBD] px-6 text-lg font-bold text-white hover:bg-[#0B5595]">Imprimir comprobante</a>
            @elseif ($dispensacion->estado === 'PENDIENTE_AUTORIZACION')
                <p class="mt-2 text-sm text-[#475569]">El comprobante estará disponible después de la autorización y confirmación de la entrega.</p>
            @else
                <p class="mt-2 text-sm text-[#475569]">El comprobante de simulación aún no se ha emitido.</p>
                @if (config('dispensacion.comprobante_simulado') && $dispensacion->estado === 'CONFIRMADA')
                    <form method="POST" action="{{ route('mostrador.comprobante', $dispensacion->id) }}" class="mt-3">@csrf<button class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 font-semibold text-[#0F6CBD]">Reintentar emisión simulada</button></form>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>

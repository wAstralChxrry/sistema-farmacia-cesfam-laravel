<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('controlados.pendientes') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver a autorizaciones</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Solicitud #{{ $dispensacion->id }}</h1>
        <p class="mt-1 text-sm text-[#475569]">Revisa la información antes de autorizar.</p>
    </x-slot>
    <div class="mx-auto max-w-5xl space-y-5">
        @if ($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><p class="font-semibold">No se pudo autorizar la solicitud.</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section aria-labelledby="atencion-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="atencion-titulo" class="text-lg font-semibold text-[#0F172A]">Datos de la atención</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-[#475569]">Paciente</dt><dd class="mt-1 font-semibold">{{ $dispensacion->paciente }} · {{ $dispensacion->rut }}</dd></div>
                <div><dt class="text-[#475569]">Receta</dt><dd class="mt-1 font-semibold">{{ $dispensacion->receta }} · {{ $dispensacion->tipo_receta === 'RETENCION' ? 'Retención' : 'Estándar' }}</dd></div>
                <div><dt class="text-[#475569]">Registrada por</dt><dd class="mt-1 font-semibold">{{ $dispensacion->registrador }}</dd></div>
                <div><dt class="text-[#475569]">Fecha y hora</dt><dd class="mt-1 font-semibold">{{ $dispensacion->fecha_hora }}</dd></div>
                @if ($dispensacion->justificacion_cuota)<div class="sm:col-span-2"><dt class="text-[#475569]">Justificación por exceso de cuota</dt><dd class="mt-1">{{ $dispensacion->justificacion_cuota }}</dd></div>@endif
            </dl>
        </section>
        <section aria-labelledby="detalle-titulo" class="overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white" tabindex="0">
            <h2 id="detalle-titulo" class="p-5 text-lg font-semibold">Medicamentos solicitados</h2>
            <p class="px-5 text-sm text-[#475569]">Los lotes son propuestas y no están reservados; el sistema vuelve a comprobarlos al autorizar.</p>
            <table class="mt-3 w-full min-w-[520px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th scope="col" class="p-3">Producto</th><th scope="col" class="p-3">Lote propuesto</th><th scope="col" class="p-3">Cantidad</th><th scope="col" class="p-3">Clasificación</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($detalles as $detalle)<tr><td class="p-3">{{ $detalle->producto }}</td><td class="p-3">{{ $detalle->numero_lote ?? 'Por asignar' }}</td><td class="p-3">{{ $detalle->cantidad }}</td><td class="p-3">{{ $detalle->controlado ? 'Controlado' : 'No controlado' }}</td></tr>@empty<tr><td colspan="4" class="p-4">La solicitud no tiene medicamentos registrados.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section aria-labelledby="autorizar-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 id="autorizar-titulo" class="text-lg font-semibold">Autorizar dispensación</h2>
            <p class="mt-1 text-sm text-[#475569]">Ingresa tu contraseña para confirmar la autorización. No puedes autorizar una solicitud que registraste tú.</p>
            <form method="POST" action="{{ route('controlados.autorizar', $dispensacion->id) }}" class="mt-4 space-y-4">@csrf
                <label for="password" class="block max-w-sm text-sm font-medium text-[#334155]">Contraseña del químico farmacéutico
                    <input id="password" name="password" type="password" autocomplete="current-password" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3">
                </label>
                <div class="flex flex-wrap gap-3"><a href="{{ route('controlados.pendientes') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold">Cancelar</a><button type="submit" class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white hover:bg-[#0B5595]">Autorizar dispensación</button></div>
            </form>
        </section>
    </div>
</x-app-layout>

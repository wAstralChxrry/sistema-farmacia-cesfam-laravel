<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-[#0F172A]">Detalle de recepción</h1></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-1 py-2 sm:px-4">
        <a class="text-sm font-semibold text-[#0F6CBD] hover:underline" href="{{ route('remesas.index') }}">← Volver al historial</a>
        <section class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm"><h2 class="font-semibold text-[#0F172A]">Guía {{ $remesa->guia_despacho }}</h2><dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3"><div><dt class="text-[#64748B]">Establecimiento</dt><dd>{{ $remesa->establecimiento }}</dd></div><div><dt class="text-[#64748B]">Fecha de recepción</dt><dd>{{ \Carbon\Carbon::parse($remesa->fecha_recepcion)->format('d-m-Y') }}</dd></div><div><dt class="text-[#64748B]">Responsable</dt><dd>{{ $remesa->usuario }}</dd></div></dl></section>
        <section class="space-y-3"><h2 class="font-semibold text-[#0F172A]">Productos recibidos</h2>
            @foreach ($detalles as $detalle)
                <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm"><h3 class="font-semibold text-[#0F172A]">{{ $detalle->producto }}</h3><dl class="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4"><div><dt class="text-[#64748B]">Lote</dt><dd class="break-words">{{ $detalle->numero_lote }}</dd></div><div><dt class="text-[#64748B]">Vencimiento</dt><dd>{{ \Carbon\Carbon::parse($detalle->fecha_vencimiento)->format('d-m-Y') }}</dd></div><div><dt class="text-[#64748B]">Despachado</dt><dd>{{ $detalle->cantidad_despachada }}</dd></div><div><dt class="text-[#64748B]">Recibido</dt><dd>{{ $detalle->cantidad_recibida }}</dd></div></dl>@if ($detalle->observacion)<p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><strong>Observación:</strong> {{ $detalle->observacion }}</p>@endif</article>
            @endforeach
        </section>
    </div>
</x-app-layout>

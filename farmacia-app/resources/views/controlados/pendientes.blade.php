<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Volver al inicio</a>
        <h1 class="mt-3 text-2xl font-bold text-[#0F172A]">Autorizaciones</h1>
        <p class="mt-1 text-sm text-[#475569]">Revisa las dispensaciones que necesitan autorización farmacéutica.</p>
    </x-slot>

    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    @include('controlados.alertas-libro')
    @if (($descuadres ?? collect())->isNotEmpty())
        <section aria-labelledby="descuadres-pendientes" class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5">
            <h2 id="descuadres-pendientes" class="font-semibold text-amber-950">Diferencias entre libro y stock</h2>
            <p class="mt-1 text-sm text-amber-950">Una recepción posterior puede causar esta diferencia; revisa los movimientos en el libro.</p>
            <ul class="mt-3 space-y-1 text-sm text-amber-950">@foreach ($descuadres as $descuadre)<li>{{ $descuadre->producto }}: libro {{ $descuadre->saldo_libro }} · stock {{ $descuadre->stock_actual }}</li>@endforeach</ul>
            <a href="{{ route('controlled-ledger.index') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-[#0F6CBD] underline">Abrir libro de controlados</a>
        </section>
    @endif

    <section aria-labelledby="pendientes-titulo" class="rounded-xl border border-[#CBD5E1] bg-white p-5">
        <h2 id="pendientes-titulo" class="text-lg font-semibold text-[#0F172A]">Pendientes de autorización</h2>
        <p class="mt-1 text-sm text-[#475569]">Cada solicitud debe ser autorizada por un químico farmacéutico distinto de quien la registró.</p>
        <div class="mt-4 divide-y divide-[#E2E8F0]">
            @forelse ($pendientes as $pendiente)
                <article class="flex flex-wrap items-center justify-between gap-4 py-4">
                    <div class="min-w-0 text-sm text-[#334155]">
                        <p class="font-semibold text-[#0F172A]">Solicitud #{{ $pendiente->id }} · {{ $pendiente->paciente }}</p>
                        <p class="mt-1">RUT: {{ $pendiente->rut }} · Receta: {{ $pendiente->receta }} ({{ $pendiente->tipo_receta === 'RETENCION' ? 'retención' : 'estándar' }})</p>
                        <p class="mt-1 text-[#475569]">Registrada por {{ $pendiente->registrador }} · {{ $pendiente->fecha_hora }}</p>
                    </div>
                    <a href="{{ route('controlados.detalle', $pendiente->id) }}" class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB]">Abrir solicitud <span class="sr-only">{{ $pendiente->id }}</span></a>
                </article>
            @empty
                <p class="py-5 text-sm text-[#475569]">No hay solicitudes pendientes de autorización.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $pendientes->links() }}</div>
    </section>
</x-app-layout>

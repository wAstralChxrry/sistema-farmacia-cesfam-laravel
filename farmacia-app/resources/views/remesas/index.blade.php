<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-[#0F172A]">Recepción de remesas</h1><p class="mt-1 text-sm text-[#475569]">Registra los productos recibidos a través de CENABAST como intermediario.</p></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-1 py-2 sm:px-4">
        <div class="flex flex-wrap items-center justify-between gap-4"><p class="text-sm text-[#475569]">Consulta las remesas recibidas o registra una nueva entrega.</p><a class="rounded-lg bg-[#0F6CBD] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0B5595]" href="{{ route('remesas.create') }}">Nueva recepción</a></div>
        <div class="space-y-3" aria-label="Historial de remesas">
            @forelse ($remesas as $remesa)
                <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2"><div><h2 class="font-semibold text-[#0F172A]">Guía {{ $remesa->guia_despacho }}</h2><p class="mt-1 text-sm text-[#64748B]">Recibida el {{ \Carbon\Carbon::parse($remesa->fecha_recepcion)->format('d-m-Y') }}</p></div><span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-800">{{ ucfirst(mb_strtolower($remesa->estado)) }}</span></div>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2"><div><dt class="text-[#64748B]">Establecimiento</dt><dd class="font-medium text-[#334155]">{{ $remesa->establecimiento }}</dd></div><div><dt class="text-[#64748B]">Responsable</dt><dd class="font-medium text-[#334155]">{{ $remesa->usuario }}</dd></div></dl>
                    <a class="mt-4 inline-block text-sm font-semibold text-[#0F6CBD] underline" href="{{ route('remesas.show', $remesa->id) }}">Ver detalle de la guía</a>
                </article>
            @empty
                <div class="rounded-xl border border-[#CBD5E1] bg-white p-6 text-sm text-[#475569]"><p class="font-semibold text-[#0F172A]">Aún no hay remesas registradas.</p><p class="mt-1">Selecciona «Nueva recepción» para agregar la primera.</p></div>
            @endforelse
        </div>
        {{ $remesas->links() }}
    </div>
</x-app-layout>

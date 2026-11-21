<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold">Pedidos a CENABAST</h1><p class="mt-1 text-sm text-[#475569]">CENABAST participa como intermediario en el abastecimiento.</p></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-1 py-2 sm:px-4">
        <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-sm text-[#475569]">Consulta los pedidos o revisa una propuesta de reposición.</p><div class="flex gap-3"><a class="rounded-lg border border-[#0F6CBD] px-4 py-2 text-sm font-semibold text-[#0F6CBD]" href="{{ route('pedidos.configure') }}">Configurar stock</a><a class="rounded-lg bg-[#0F6CBD] px-4 py-2 text-sm font-semibold text-white" href="{{ route('pedidos.create') }}">Nuevo pedido</a></div></div>
        @forelse ($pedidos as $pedido)
            <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm"><div class="flex flex-wrap justify-between gap-2"><h2 class="font-semibold">Orden {{ $pedido->numero_orden }}</h2><span class="rounded-full bg-[#E6F1FB] px-3 py-1 text-xs font-semibold text-[#0F6CBD]">{{ ucfirst(mb_strtolower($pedido->estado)) }}</span></div><p class="mt-2 text-sm text-[#475569]">{{ $pedido->establecimiento }} · {{ \Carbon\Carbon::parse($pedido->fecha_emision)->format('d-m-Y') }} · {{ $pedido->usuario }}</p><a class="mt-3 inline-block text-sm font-semibold text-[#0F6CBD] underline" href="{{ route('pedidos.show', $pedido->id) }}">Ver pedido</a></article>
        @empty
            <div class="rounded-xl border border-[#CBD5E1] bg-white p-5 text-sm">Aún no hay pedidos registrados. Selecciona «Nuevo pedido» para comenzar.</div>
        @endforelse
        {{ $pedidos->links() }}
    </div>
</x-app-layout>

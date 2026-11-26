<x-app-layout>
    <x-slot name="header"><a href="{{ route('inventario.index') }}" class="text-sm font-semibold text-[#0F6CBD] underline">Revisar existencias</a><h1 class="mt-2 text-2xl font-bold">Inventario físico</h1><p class="mt-1 text-sm text-[#475569]">Registra un conteo de simulación por producto, establecimiento y ubicación.</p></x-slot>
    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @if (auth()->user()->role === \App\Enums\UserRole::Administrador && auth()->user()->hasPermission('productos.gestionar'))
        <section class="rounded-xl border border-[#CBD5E1] bg-white p-5">
            <h2 class="font-semibold">Iniciar toma</h2>
            <p class="mt-2 text-sm text-[#475569]">Se guardará una referencia del stock de los lotes registrados. Los lotes sin contar no se ajustan.</p>
            <form method="POST" action="{{ route('inventario.fisico.crear') }}" class="mt-4 grid gap-4 sm:grid-cols-3">@csrf
                <label>Producto<select name="producto_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona</option>@foreach ($productos as $producto)<option value="{{ $producto->id }}" @selected(old('producto_id') == $producto->id)>{{ $producto->nombre }} {{ $producto->concentracion }}</option>@endforeach</select></label>
                <label>Establecimiento<select name="establecimiento_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona</option>@foreach ($establecimientos as $establecimiento)<option value="{{ $establecimiento->id }}" @selected(old('establecimiento_id') == $establecimiento->id)>{{ $establecimiento->nombre }}</option>@endforeach</select></label>
                <label>Ubicación<select name="ubicacion" required class="mt-1 block min-h-11 w-full rounded-lg border border-[#94A3B8] px-3"><option value="">Selecciona</option><option value="BODEGA" @selected(old('ubicacion') === 'BODEGA')>Bodega</option><option value="VITRINA" @selected(old('ubicacion') === 'VITRINA')>Vitrina</option></select></label>
                <button class="min-h-11 rounded-lg bg-[#0F6CBD] px-5 font-semibold text-white sm:col-span-3 sm:justify-self-start">Iniciar conteo</button>
            </form>
        </section>
    @endif
    <section class="mt-5 overflow-x-auto rounded-xl border border-[#CBD5E1] bg-white p-5" tabindex="0" role="region" aria-label="Tomas de inventario">
        <h2 class="font-semibold">Tomas registradas</h2><table class="mt-3 w-full min-w-[700px] text-left text-sm"><thead class="bg-[#F8FAFC]"><tr><th class="p-2">Fecha</th><th class="p-2">Producto</th><th class="p-2">Establecimiento / ubicación</th><th class="p-2">Responsable</th><th class="p-2">Estado</th><th class="p-2">Detalle</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($sesiones as $sesion)<tr><td class="p-2">{{ $sesion->created_at }}</td><td class="p-2">{{ $sesion->producto }}</td><td class="p-2">{{ $sesion->establecimiento }} / {{ $sesion->ubicacion }}</td><td class="p-2">{{ $sesion->creador }}</td><td class="p-2">{{ $sesion->estado === 'BORRADOR' ? 'Borrador' : 'Confirmado' }}</td><td class="p-2"><a class="font-semibold text-[#0F6CBD] underline" href="{{ route('inventario.fisico.show', $sesion->id) }}">Ver toma</a></td></tr>@empty<tr><td colspan="6" class="p-4">No hay tomas registradas.</td></tr>@endforelse
        </tbody></table><div class="mt-4">{{ $sesiones->links() }}</div>
    </section>
</x-app-layout>

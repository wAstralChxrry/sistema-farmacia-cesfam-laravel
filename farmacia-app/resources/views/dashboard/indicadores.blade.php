<section id="dashboard-indicadores" aria-labelledby="indicadores-title" class="mb-8">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 id="indicadores-title" class="text-lg font-semibold text-[#0F172A]">Estado de la farmacia</h2>
            <p class="mt-1 text-sm text-[#64748B]">Resumen de todos los establecimientos. Actualizado a las {{ $datos['actualizado']->format('H:i:s') }}.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#CBD5E1] bg-white px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#F8FAFC]">Actualizar ahora</a>
    </div>
    <p data-error-actualizacion hidden role="status" class="mb-4 rounded-lg border border-[#B45309] bg-[#FFFBEB] p-3 text-sm text-[#78350F]">No se pudo actualizar el resumen. Se muestran los últimos datos; puedes usar «Actualizar ahora» para reintentar.</p>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-[#64748B]">Unidades disponibles</p>
            <p class="mt-3 text-3xl font-bold text-[#0F172A]">{{ number_format($datos['productos']->sum('cantidad'), 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Incluye lotes vigentes, incluso próximos a vencer</p>
        </article>
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-[#64748B]">Recetas atendidas</p>
            <p class="mt-3 text-3xl font-bold text-[#0F172A]">{{ number_format($datos['recetas'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Recetas distintas con entrega confirmada</p>
        </article>
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-[#64748B]">Stock crítico</p>
            <p class="mt-3 text-3xl font-bold text-[#B45309]">{{ number_format($datos['criticos']->count(), 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Productos por establecimiento bajo el mínimo</p>
        </article>
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-[#64748B]">Quiebres de stock</p>
            <p class="mt-3 text-3xl font-bold text-[#B91C1C]">{{ number_format($datos['quiebres']->count(), 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Productos sin unidades vigentes por establecimiento</p>
        </article>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#0F172A]">Stock por categoría</h3>
            <p class="mt-1 text-xs text-[#64748B]">Unidades de lotes vigentes.</p>
            <ul class="mt-4 divide-y divide-[#E2E8F0]">
                @forelse ($datos['categorias'] as $categoria)
                    <li class="flex justify-between gap-4 py-3 text-sm"><span>{{ $categoria['nombre'] }} <span class="text-[#64748B]">({{ $categoria['productos'] }} productos)</span></span><strong>{{ number_format($categoria['cantidad'], 0, ',', '.') }}</strong></li>
                @empty
                    <li class="py-3 text-sm text-[#64748B]">Aún no hay productos registrados.</li>
                @endforelse
            </ul>
        </article>
        <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-[#0F172A]">Productos más solicitados</h3>
            <p class="mt-1 text-xs text-[#64748B]">Unidades entregadas en dispensaciones confirmadas, histórico completo.</p>
            <ol class="mt-4 divide-y divide-[#E2E8F0]">
                @forelse ($datos['masSolicitados'] as $producto)
                    <li class="flex justify-between gap-4 py-3 text-sm"><span>{{ $producto->nombre }} {{ $producto->concentracion }}</span><strong>{{ number_format($producto->cantidad, 0, ',', '.') }}</strong></li>
                @empty
                    <li class="py-3 text-sm text-[#64748B]">Aún no hay entregas confirmadas.</li>
                @endforelse
            </ol>
        </article>
    </div>

    <article class="mt-4 rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h3 class="font-semibold text-[#0F172A]">Productos con stock crítico</h3><p class="mt-1 text-xs text-[#64748B]">Según el stock mínimo y, cuando está configurado, el umbral de reposición del establecimiento. Los pedidos pendientes no se suman al stock.</p></div>
            <a href="{{ route('pedidos.configure') }}" class="text-sm font-semibold text-[#0F6CBD] hover:underline">Configurar stock</a>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[480px] text-left text-sm">
                <thead class="text-[#64748B]"><tr><th class="pb-2">Producto</th><th class="pb-2">Establecimiento</th><th class="pb-2">Stock / mínimo</th><th class="pb-2">Estado</th></tr></thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($datos['criticos'] as $producto)
                        <tr><td class="py-3">{{ $producto['nombre'] }}</td><td class="py-3">{{ $producto['establecimiento'] }}</td><td class="py-3">{{ number_format($producto['stock'], 0, ',', '.') }} / {{ number_format($producto['minimo'], 0, ',', '.') }}</td><td class="py-3 font-medium {{ $producto['stock'] === 0 ? 'text-[#B91C1C]' : 'text-[#B45309]' }}">{{ $producto['stock'] === 0 ? 'Sin stock vigente' : 'Crítico' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-[#64748B]">No hay productos con stock crítico.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <details class="mt-4 rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
        <summary class="cursor-pointer font-semibold text-[#0F172A]">Ver stock por producto</summary>
        <p class="mt-2 text-xs text-[#64748B]">Total de unidades de lotes vigentes en todos los establecimientos.</p>
        <div class="mt-3 overflow-x-auto"><table class="w-full min-w-[400px] text-left text-sm"><thead class="text-[#64748B]"><tr><th class="pb-2">Producto</th><th class="pb-2">Categoría</th><th class="pb-2">Unidades</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse ($datos['productos'] as $producto)
                <tr><td class="py-3">{{ $producto->nombre }} {{ $producto->concentracion }}</td><td class="py-3">{{ $producto->categoria }}</td><td class="py-3">{{ number_format($producto->cantidad, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-3 text-[#64748B]">Aún no hay productos registrados.</td></tr>
            @endforelse
        </tbody></table></div>
    </details>
</section>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    let actualizandoIndicadores = false;
    const actualizarIndicadores = async () => {
        if (document.hidden || actualizandoIndicadores) return;
        actualizandoIndicadores = true;
        try {
            const response = await fetch(@json(route('dashboard')), { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok || response.redirected) throw new Error('No se pudo actualizar el resumen');
            const documentUpdated = new DOMParser().parseFromString(await response.text(), 'text/html');
            const current = document.getElementById('dashboard-indicadores');
            const updated = documentUpdated.getElementById('dashboard-indicadores');
            if (!current || !updated) throw new Error('El resumen no está disponible');
            const expanded = current.querySelector('details')?.open;
            const selector = 'a, button, summary, [tabindex]';
            const focusIndex = Array.from(current.querySelectorAll(selector)).indexOf(document.activeElement);
            current.replaceWith(updated);
            if (expanded) updated.querySelector('details').open = true;
            if (focusIndex >= 0) updated.querySelectorAll(selector)[focusIndex]?.focus({ preventScroll: true });
        } catch {
            const error = document.querySelector('#dashboard-indicadores [data-error-actualizacion]');
            if (error) error.hidden = false;
        } finally {
            actualizandoIndicadores = false;
        }
    };
    window.setInterval(actualizarIndicadores, 45000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) actualizarIndicadores();
    });
</script>

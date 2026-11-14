<div class="flex h-[72px] items-center gap-3 border-b border-[#CBD5E1] px-4 min-[75rem]:px-5">
    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#0F6CBD] text-white" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3h8v18H8zM4 8h4m8 0h4M4 16h4m8 0h4M11 8h2m-2 4h2m-2 4h2" /></svg>
    </span>
    <div class="block sm:hidden min-[75rem]:block">
        <div class="text-sm font-bold leading-tight text-[#0F172A]">Farmacia CESFAM</div>
        <div class="text-xs text-[#64748B]">Sistema asistencial</div>
    </div>
</div>

<nav class="flex-1 space-y-1 overflow-y-auto px-2 py-4 min-[75rem]:px-3" aria-label="Navegación principal">
    <a href="{{ route('dashboard') }}" @class([
        'group flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors',
        'bg-[#E6F1FB] text-[#0F6CBD]' => request()->routeIs('dashboard'),
        'text-[#334155] hover:bg-[#F1F5F9]' => ! request()->routeIs('dashboard'),
    ]) title="Dashboard">
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg>
        <span class="inline sm:hidden min-[75rem]:inline">Dashboard</span>
    </a>

    @foreach ($navigationModules as $module)
        @php
            $moduleRoute = match ($module['key']) {
                'users' => 'users.index',
                'products' => 'productos.index',
                'inventory' => 'inventario.index',
                'dispensing' => 'mostrador.index',
                'authorizations' => 'controlados.pendientes',
                'third-party' => 'terceros.index',
                'crash-cart' => 'carro.index',
                'alerts' => 'alertas.index',
                'orders' => 'pedidos.index',
                'reports' => 'reportes.index',
                'shipments' => 'remesas.index',
                'controlled-ledger' => 'controlled-ledger.index',
                default => null,
            };
            $moduleIsActive = $module['active'] && $moduleRoute !== null;
            $moduleSelected = $moduleIsActive && match ($module['key']) {
                'users' => request()->routeIs('users.*'),
                'orders' => request()->routeIs('pedidos.*'),
                'reports' => request()->routeIs('reportes.*'),
                'dispensing' => request()->routeIs('mostrador.*'),
                'authorizations' => request()->routeIs('controlados.pendientes', 'controlados.detalle'),
                'shipments' => request()->routeIs('remesas.*'),
                'crash-cart' => request()->routeIs('carro.*', 'unidosis.*'),
                default => request()->routeIs($moduleRoute),
            };
        @endphp

        @if ($moduleIsActive)
            <a href="{{ route($moduleRoute) }}" @class([
                'group flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors',
                'bg-[#E6F1FB] text-[#0F6CBD]' => $moduleSelected,
                'text-[#334155] hover:bg-[#F1F5F9]' => ! $moduleSelected,
            ]) title="{{ $module['label'] }}">
                <span class="flex size-5 shrink-0 items-center justify-center" aria-hidden="true">
                    @if ($module['key'] === 'users')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.8a4 4 0 0 1 0 7.6M20 21v-2a4 4 0 0 0-3-3.87"/></svg>
                    @else
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18m-9-9h18"/><circle cx="12" cy="12" r="9"/></svg>
                    @endif
                </span>
                <span class="inline sm:hidden min-[75rem]:inline">{{ $module['label'] }}</span>
            </a>
        @else
            <div class="group flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm text-[#94A3B8]" title="{{ $module['label'] }} · Próximamente" aria-disabled="true">
                <span class="flex size-5 shrink-0 items-center justify-center" aria-hidden="true">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg>
                </span>
                <span class="inline sm:hidden min-[75rem]:inline">{{ $module['label'] }}</span>
                <span class="sr-only">Próximamente</span>
            </div>
        @endif
    @endforeach
</nav>

<div class="border-t border-[#CBD5E1] p-3 min-[75rem]:p-4">
    <div class="hidden text-xs text-[#64748B] min-[75rem]:block">Sesión de {{ $currentRoleLabel }}</div>
    <button type="button" class="mt-1 flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-[#334155] hover:bg-[#F1F5F9] sm:hidden" @click="logoutOpen = true; mobileNavOpen = false">
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
        <span>Cerrar sesión</span>
    </button>
</div>

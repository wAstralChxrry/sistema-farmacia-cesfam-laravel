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
    ]) title="Dashboard" aria-label="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg>
        <span class="inline sm:hidden min-[75rem]:inline">Dashboard</span>
    </a>

    @php
        $moduleGroups = [
            'Datos maestros' => ['products'],
            'Operaciones' => ['dispensing', 'shipments', 'orders', 'authorizations', 'third-party', 'crash-cart', 'controlled-ledger'],
            'Inventario' => ['inventory'],
            'Reportes y auditoría' => ['reports', 'audit'],
            'Administración' => ['users', 'alerts'],
        ];
    @endphp
    @foreach ($moduleGroups as $groupLabel => $groupKeys)
        @php $groupModules = collect($navigationModules)->filter(fn ($module) => in_array($module['key'], $groupKeys, true)); @endphp
        @if ($groupModules->isNotEmpty())
            <div class="px-3 pt-4 pb-1 text-xs font-semibold uppercase text-[#475569] sm:hidden min-[75rem]:block">{{ $groupLabel }}</div>
        @endif
    @foreach ($groupModules as $module)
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
                'audit' => 'auditoria.index',
                'shipments' => 'remesas.index',
                'controlled-ledger' => 'controlled-ledger.index',
                default => null,
            };
            $moduleIsActive = $module['active'] && $moduleRoute !== null;
            $moduleLabel = $module['key'] === 'inventory' ? 'Revisar existencias' : $module['label'];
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
            ]) title="{{ $moduleLabel }}" aria-label="{{ $moduleLabel }}" @if ($moduleSelected) aria-current="page" @endif>
                <span class="flex size-5 shrink-0 items-center justify-center" aria-hidden="true">
                    @if ($module['key'] === 'users')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.8a4 4 0 0 1 0 7.6M20 21v-2a4 4 0 0 0-3-3.87"/></svg>
                    @elseif ($module['key'] === 'products')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 3.5a5 5 0 0 1 7.1 7.1l-6.2 6.2a5 5 0 0 1-7.1-7.1zM7.4 6.6l7.1 7.1"/></svg>
                    @elseif ($module['key'] === 'inventory')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10M7.5 5 16.5 9"/></svg>
                    @elseif ($module['key'] === 'orders')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M9 9h6M9 13h6M9 17h4"/></svg>
                    @elseif ($module['key'] === 'alerts')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                    @elseif ($module['key'] === 'controlled-ledger')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 5a2 2 0 0 1 2-2h12v17H7a2 2 0 0 1 0-4h12M5 5v13M9 7h6M9 11h6"/></svg>
                    @elseif ($module['key'] === 'reports')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6zM14 3v5h4M9 17v-3m3 3v-6m3 6v-4"/></svg>
                    @elseif ($module['key'] === 'audit')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.4 2.8 7.9 7 10 4.2-2.1 7-5.6 7-10V6zM9 12l2 2 4-4"/></svg>
                    @elseif ($module['key'] === 'dispensing')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 11h16M8 8h3m-3 7h3m4 0h1m-1 3h1"/></svg>
                    @elseif ($module['key'] === 'authorizations')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 5V3h6v2M8.5 13l2.5 2.5 4.5-5"/></svg>
                    @elseif ($module['key'] === 'third-party')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="3"/><path d="M3 20v-1a6 6 0 0 1 9-5.2M15 17h6m-2.5-2.5L21 17l-2.5 2.5"/></svg>
                    @elseif ($module['key'] === 'crash-cart')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="13" rx="2"/><path d="M12 8v7m-3.5-3.5h7M7 21h.01M17 21h.01M7 18v3m10-3v3"/></svg>
                    @elseif ($module['key'] === 'shipments')
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>
                    @else
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18m-9-9h18"/><circle cx="12" cy="12" r="9"/></svg>
                    @endif
                </span>
                <span class="inline sm:hidden min-[75rem]:inline">{{ $moduleLabel }}</span>
            </a>
            @if ($module['key'] === 'inventory' && auth()->user()->hasPermission('inventario.consultar'))
                <a href="{{ route('inventario.fisico.index') }}" @class([
                    'group flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors',
                    'bg-[#E6F1FB] text-[#0F6CBD]' => request()->routeIs('inventario.fisico.*'),
                    'text-[#334155] hover:bg-[#F1F5F9]' => ! request()->routeIs('inventario.fisico.*'),
                ]) title="Inventario físico" aria-label="Inventario físico" @if (request()->routeIs('inventario.fisico.*')) aria-current="page" @endif>
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6M9 9h6M9 13h6M9 17h4"/></svg>
                    <span class="inline sm:hidden min-[75rem]:inline">Inventario físico</span>
                </a>
            @endif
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
    @endforeach
</nav>

<div class="border-t border-[#CBD5E1] p-3 min-[75rem]:p-4">
    <div class="hidden text-xs text-[#64748B] min-[75rem]:block">Sesión de {{ $currentRoleLabel }}</div>
    <button type="button" class="mt-1 flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-[#334155] hover:bg-[#F1F5F9] sm:hidden" @click="logoutOpen = true; mobileNavOpen = false">
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
        <span>Cerrar sesión</span>
    </button>
</div>

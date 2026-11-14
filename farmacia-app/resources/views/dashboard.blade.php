<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-[#0F766E]">Vista de {{ $role->label() }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Hola, {{ $userName }}</h1>
            <p class="mt-2 text-sm text-[#64748B]">Este es tu espacio de trabajo en Farmacia CESFAM.</p>
        </div>
    </x-slot>

    @if ($role === \App\Enums\UserRole::Administrador)
        @include('dashboard.indicadores', ['datos' => $indicadores])
        <section aria-label="Resumen de usuarios" class="mb-8 grid gap-4 sm:grid-cols-2">
            <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#64748B]">Cuentas activas</p>
                <p class="mt-3 text-3xl font-bold text-[#0F172A]">{{ number_format($activeUsers, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-[#64748B]">Pueden iniciar sesión</p>
            </article>
            <article class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#64748B]">Cuentas inactivas</p>
                <p class="mt-3 text-3xl font-bold text-[#0F172A]">{{ number_format($inactiveUsers, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-[#64748B]">Su historial se conserva</p>
            </article>
        </section>
    @endif

    <section aria-labelledby="modules-title">
        <div class="mb-4 flex items-end justify-between gap-4">
            <div>
                <h2 id="modules-title" class="text-lg font-semibold text-[#0F172A]">Tus módulos</h2>
                <p class="mt-1 text-sm text-[#64748B]">La navegación se limita a las funciones de tu rol.</p>
            </div>
            @if ($role === \App\Enums\UserRole::Administrador)
                <a href="{{ route('users.index') }}" class="hidden min-h-10 items-center rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white hover:bg-[#0B5595] sm:inline-flex">Gestionar usuarios</a>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($modules as $module)
                @php
                    $moduleRoute = match ($module['key']) {
                        'users' => 'users.index',
                        'products' => 'productos.index',
                        'inventory' => 'inventario.index',
                        'dispensing' => 'mostrador.index',
                        'authorizations' => 'controlados.pendientes',
                        'third-party' => 'terceros.index',
                        'crash-cart' => 'carro.index',
                        'orders' => 'pedidos.index',
                        'reports' => 'reportes.index',
                        'audit' => 'auditoria.index',
                        'alerts' => 'alertas.index',
                        'shipments' => 'remesas.index',
                        'controlled-ledger' => 'controlled-ledger.index',
                        default => null,
                    };
                    $moduleAvailable = $module['active'] && $moduleRoute !== null;
                @endphp
                <article class="flex min-h-40 flex-col rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-[#E6F1FB] text-[#0F6CBD]" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18m-9-9h18"/><circle cx="12" cy="12" r="9"/></svg>
                        </span>
                        @if ($moduleAvailable)
                            <span class="rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium text-[#15803D]">Disponible</span>
                        @else
                            <span class="rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium text-[#64748B]">En preparación</span>
                        @endif
                    </div>
                    <h3 class="mt-4 font-semibold text-[#0F172A]">{{ $module['label'] }}</h3>
                    <div class="mt-auto pt-4">
                        @if ($moduleAvailable)
                            <a href="{{ route($moduleRoute) }}" class="inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-[#0F6CBD] hover:underline">Abrir módulo <x-arrow-icon /></a>
                        @else
                            <span class="text-sm text-[#64748B]">Se habilitará en su sprint.</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</x-app-layout>

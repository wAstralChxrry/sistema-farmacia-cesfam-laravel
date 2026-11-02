<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm font-medium text-[#0F6CBD] hover:underline"><x-arrow-icon direction="left" /> Volver al Dashboard</a>
                <h1 class="mt-3 text-2xl font-bold tracking-tight">Usuarios</h1>
                <p class="mt-1 text-sm text-[#64748B]">Cuentas activas e inactivas · {{ $activeCount }} activas · {{ $inactiveCount }} inactivas</p>
            </div>
            <a href="{{ route('users.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white shadow-sm hover:bg-[#0B5595] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD] focus:ring-offset-2">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14m-7-7h14"/></svg>
                Nuevo usuario
            </a>
        </div>
    </x-slot>

    <div class="mb-5 flex gap-3 rounded-lg border border-[#BFDBFE] bg-[#EFF6FC] p-4 text-sm text-[#1E3A5F]">
        <svg class="mt-0.5 size-5 shrink-0 text-[#0F6CBD]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
        <p><strong>Las cuentas no se eliminan.</strong> Al desactivar un usuario, se conserva su historial y ya no puede iniciar sesión.</p>
    </div>

    <section class="overflow-hidden rounded-xl border border-[#CBD5E1] bg-white shadow-sm" aria-label="Listado de usuarios">
        <form method="GET" action="{{ route('users.index') }}" class="grid gap-3 border-b border-[#CBD5E1] p-4 sm:grid-cols-[minmax(220px,1fr)_200px_170px_auto]">
            <label class="relative block">
                <span class="sr-only">Buscar por nombre o RUT</span>
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#64748B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                <input name="q" value="{{ request('q') }}" placeholder="Buscar por nombre o RUT" class="min-h-10 w-full rounded-lg border border-[#CBD5E1] pl-9 pr-3 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
            </label>
            <label>
                <span class="sr-only">Filtrar por rol</span>
                <select name="role" class="min-h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
                    <option value="">Todos los roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filtrar por estado</span>
                <select name="status" class="min-h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
                    <option value="">Todos los estados</option>
                    <option value="active" @selected(request('status') === 'active')>Activos</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactivos</option>
                </select>
            </label>
            <button class="min-h-10 rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#EFF6FC]">Filtrar</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wide text-[#475569]">
                    <tr>
                        <th scope="col" class="px-4 py-3">RUT</th>
                        <th scope="col" class="px-4 py-3">Nombre</th>
                        <th scope="col" class="px-4 py-3">Rol</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Creado</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($users as $user)
                        <tr class="hover:bg-[#F8FAFC]">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-[#334155]">{{ $user->rut }}</td>
                            <td class="px-4 py-3 font-medium text-[#0F172A]">{{ $user->name }}<div class="mt-0.5 text-xs text-[#64748B]">{{ $user->phone }}</div></td>
                            <td class="whitespace-nowrap px-4 py-3 text-[#334155]">{{ $user->role->label() }}</td>
                            <td class="px-4 py-3">
                                @if ($user->is_active)
                                    <span class="inline-flex rounded-full bg-[#DCFCE7] px-2.5 py-1 text-xs font-semibold text-[#166534]">Activo</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#E2E8F0] px-2.5 py-1 text-xs font-semibold text-[#475569]">Inactivo</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-[#475569]">{{ $user->created_at?->format('d-m-Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('users.show', $user) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#0F6CBD] px-3 text-xs font-semibold text-[#0F6CBD] hover:bg-[#EFF6FC]">Historial</a>
                                    <a href="{{ route('users.edit', $user) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#CBD5E1] px-3 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9]">Editar</a>
                                    <form method="POST" action="{{ route('users.status', $user) }}" onsubmit="return confirm('{{ $user->is_active ? '¿Desactivar esta cuenta? El historial se conservará.' : '¿Reactivar esta cuenta?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="inline-flex min-h-9 items-center rounded-lg border border-[#CBD5E1] px-3 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9]">{{ $user->is_active ? 'Desactivar' : 'Reactivar' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-[#64748B]">No hay usuarios que coincidan con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-[#CBD5E1] px-4 py-3">{{ $users->links() }}</div>
        @endif
    </section>
</x-app-layout>

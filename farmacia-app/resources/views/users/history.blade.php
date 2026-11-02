<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-[#0F6CBD] hover:underline"><x-arrow-icon direction="left" /> Volver a Usuarios</a>
        <h1 class="mt-3 text-2xl font-bold">Historial de usuario</h1>
        <p class="mt-1 text-sm text-[#64748B]">{{ $user->name }} · {{ $user->rut }} · {{ $user->role->label() }}</p>
    </x-slot>

    <section class="overflow-hidden rounded-xl border border-[#CBD5E1] bg-white shadow-sm" aria-label="Eventos de auditoría del usuario">
        <div class="border-b border-[#CBD5E1] px-5 py-4">
            <h2 class="font-semibold">Acciones registradas</h2>
            <p class="mt-1 text-sm text-[#64748B]">Los eventos se conservan aunque la cuenta se desactive.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wide text-[#475569]">
                    <tr><th scope="col" class="px-5 py-3">Fecha y hora</th><th scope="col" class="px-5 py-3">Evento</th><th scope="col" class="px-5 py-3">Usuario</th><th scope="col" class="px-5 py-3">Origen</th></tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse ($events as $event)
                        @php
                            $labels = [
                                'user.created' => 'Cuenta creada',
                                'user.updated' => 'Datos actualizados',
                                'user.deactivated' => 'Cuenta desactivada',
                                'user.activated' => 'Cuenta reactivada',
                                'login.succeeded' => 'Inicio de sesión',
                                'login.failed' => 'Intento de inicio fallido',
                                'login.blocked' => 'Acceso bloqueado',
                                'login.inactive_account_denied' => 'Cuenta inactiva rechazada',
                                'logout.succeeded' => 'Cierre de sesión',
                                'authorization.denied' => 'Acceso denegado',
                            ];
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-[#475569]">{{ $event->created_at->format('d-m-Y H:i:s') }}</td>
                            <td class="px-5 py-3 font-medium text-[#0F172A]">{{ $labels[$event->event_key] ?? $event->event_key }}</td>
                            <td class="px-5 py-3 text-[#475569]">{{ $event->actor?->name ?? 'Acceso no autenticado' }}</td>
                            <td class="px-5 py-3 text-[#475569]">{{ $event->path }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-[#64748B]">Aún no hay eventos asociados a este usuario.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($events->hasPages())<div class="border-t border-[#CBD5E1] px-5 py-3">{{ $events->links() }}</div>@endif
    </section>
</x-app-layout>

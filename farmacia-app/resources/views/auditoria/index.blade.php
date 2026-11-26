<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-[#0F172A]">Auditoría</h1>
        <p class="mt-1 text-sm text-[#64748B]">Consulta los eventos y accesos registrados en el sistema.</p>
    </x-slot>

    @php
        $nombres = [
            'authorization.denied' => 'Acceso denegado',
            'login.succeeded' => 'Inicio de sesión',
            'login.failed' => 'Intento de inicio fallido',
            'login.blocked' => 'Acceso bloqueado',
            'login.inactive_account_denied' => 'Cuenta inactiva rechazada',
            'logout.succeeded' => 'Cierre de sesión',
            'user.created' => 'Cuenta creada',
            'user.updated' => 'Cuenta actualizada',
            'user.activated' => 'Cuenta reactivada',
            'user.deactivated' => 'Cuenta desactivada',
        ];
    @endphp

    <section class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('auditoria.index') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div><label for="evento" class="block text-sm font-medium">Evento</label><select id="evento" name="evento" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm"><option value="">Todos los eventos</option>@foreach ($tipos as $tipo)<option value="{{ $tipo }}" @selected(($filtros['evento'] ?? '') === $tipo)>{{ $nombres[$tipo] ?? $tipo }}</option>@endforeach</select></div>
            <div><label for="desde" class="block text-sm font-medium">Desde</label><input id="desde" type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm"></div>
            <div><label for="hasta" class="block text-sm font-medium">Hasta</label><input id="hasta" type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="mt-1 w-full rounded-lg border-[#CBD5E1] text-sm"></div>
            <div class="flex items-end gap-3"><button class="min-h-11 rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white" type="submit">Filtrar</button><a class="inline-flex min-h-11 items-center rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white" href="{{ route('auditoria.index') }}">Limpiar filtros</a></div>
        </form>
        @if ($errors->any())<p class="mt-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>@endif
    </section>

    <section class="mt-4 overflow-hidden rounded-xl border border-[#CBD5E1] bg-white shadow-sm" aria-label="Registro de auditoría">
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase text-[#475569]"><tr><th scope="col" class="px-5 py-3">Fecha y hora</th><th scope="col" class="px-5 py-3">Evento</th><th scope="col" class="px-5 py-3">Usuario</th><th scope="col" class="px-5 py-3">Entidad</th><th scope="col" class="px-5 py-3">Origen</th><th scope="col" class="px-5 py-3">Navegador</th><th scope="col" class="px-5 py-3">Justificación de ajuste</th></tr></thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @forelse ($eventos as $evento)
                    <tr><td class="whitespace-nowrap px-5 py-3">{{ $evento->created_at->format('d-m-Y H:i:s') }}</td><td class="px-5 py-3 font-medium">{{ $nombres[$evento->event_key] ?? $evento->event_key }}@if($evento->event_key === 'stock.corrected' && ($evento->details['clasificacion'] ?? null) === 'perdida')<span class="block text-xs">Pérdida</span>@endif</td><td class="px-5 py-3">{{ $evento->actor?->name ?? 'Sin sesión iniciada' }}</td><td class="px-5 py-3">{{ $evento->entidad ?? '—' }}{{ $evento->entidad_id ? ' #'.$evento->entidad_id : '' }}</td><td class="px-5 py-3">{{ $evento->ip_address ?? '—' }}</td><td class="px-5 py-3">{{ $evento->details['navegador'] ?? 'No registrado' }}</td><td class="px-5 py-3">{{ $evento->event_key === 'stock.corrected' ? ($evento->details['motivo'] ?? '—') : '—' }}</td></tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-[#64748B]">No hay eventos para los filtros seleccionados.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($eventos->hasPages())<div class="border-t border-[#CBD5E1] px-5 py-3">{{ $eventos->links() }}</div>@endif
    </section>
</x-app-layout>

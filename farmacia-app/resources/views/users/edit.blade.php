<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-[#0F6CBD] hover:underline"><x-arrow-icon direction="left" /> Volver a Usuarios</a>
        <h1 class="mt-3 text-2xl font-bold">Editar usuario</h1>
        <p class="mt-1 text-sm text-[#64748B]">{{ $user->name }} · {{ $user->rut }}</p>
    </x-slot>

    <form method="POST" action="{{ route('users.update', $user) }}" class="rounded-xl border border-[#CBD5E1] bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @method('PUT')
        @include('users._form', ['user' => $user])
        <div class="mt-7 flex justify-end gap-3 border-t border-[#E2E8F0] pt-5">
            <a href="{{ route('users.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold text-[#334155] hover:bg-[#F1F5F9]">Cancelar</a>
            <button class="min-h-10 rounded-lg bg-[#0F6CBD] px-5 text-sm font-semibold text-white hover:bg-[#0B5595]">Guardar cambios</button>
        </div>
    </form>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm font-medium text-[#0F6CBD] hover:underline"><x-arrow-icon direction="left" /> Volver al Dashboard</a>
            <h1 class="mt-3 text-2xl font-bold">{{ $moduleName }}</h1>
        </div>
    </x-slot>

    <div class="rounded-xl border border-[#CBD5E1] bg-white p-8 text-center shadow-sm">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#E6F1FB] text-[#0F6CBD]" aria-hidden="true">i</span>
        <h2 class="mt-4 text-lg font-semibold">Módulo planificado</h2>
        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#64748B]">La restricción de acceso por rol ya está activa. La funcionalidad del libro se construirá en su historia correspondiente.</p>
    </div>
</x-app-layout>

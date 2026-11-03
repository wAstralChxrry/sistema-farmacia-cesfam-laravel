<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('productos.index') }}" class="text-sm text-[#0F6CBD]">Volver a Productos</a>
        <h1 class="mt-3 text-2xl font-bold">Eliminar categoría</h1>
    </x-slot>
    <section class="max-w-xl rounded-xl border border-[#CBD5E1] bg-white p-6 shadow-sm" aria-labelledby="confirmacion-titulo">
        <p class="text-sm font-semibold text-[#64748B]">Confirmación {{ $step }} de 2</p>
        <h2 id="confirmacion-titulo" class="mt-2 text-lg font-semibold">{{ $step === 1 ? '¿Quieres eliminar esta categoría?' : 'Confirma la eliminación definitiva' }}</h2>
        <p class="mt-3 text-sm text-[#334155]">Categoría: <strong>{{ $category->nombre }}</strong></p>
        @if ($productCount > 0)
            <p role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-[#991B1B]">No se puede eliminar porque tiene {{ $productCount }} {{ $productCount === 1 ? 'producto asociado' : 'productos asociados' }}. Reasigna sus productos antes de continuar.</p>
        @else
            <p class="mt-4 text-sm text-[#475569]">Esta acción elimina la categoría y no se puede deshacer.</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('productos.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#CBD5E1] px-4 text-sm font-semibold text-[#334155]">Cancelar</a>
            @if ($productCount === 0)
                @if ($step === 1)
                    <form method="POST" action="{{ route('categorias.delete.review', $category->id) }}">@csrf<button class="min-h-11 rounded-lg border border-[#B91C1C] px-4 text-sm font-semibold text-[#B91C1C]">Sí, continuar</button></form>
                @else
                    <form method="POST" action="{{ route('categorias.destroy', $category->id) }}">@csrf @method('DELETE')<button class="min-h-11 rounded-lg bg-[#B91C1C] px-4 text-sm font-semibold text-white">Sí, eliminar definitivamente</button></form>
                @endif
            @endif
        </div>
    </section>
</x-app-layout>

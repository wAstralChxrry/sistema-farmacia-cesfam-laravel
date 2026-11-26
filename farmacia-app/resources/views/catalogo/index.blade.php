<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div><a href="{{ route('dashboard') }}" class="text-sm text-[#0F6CBD]">Volver al Dashboard</a><h1 class="mt-3 text-2xl font-bold">Productos</h1><p class="mt-1 text-sm text-[#64748B]">Catálogo de productos y categorías</p></div>
            <a href="{{ route('productos.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white shadow-sm hover:bg-[#0B5595] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD] focus:ring-offset-2"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>Nuevo producto</a>
        </div>
    </x-slot>
    @if ($errors->any()) <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-red-800">{{ $errors->first() }}</div> @endif
    <section class="mb-5 rounded-xl border border-[#CBD5E1] bg-white p-4">
        <h2 class="font-semibold">Familias / categorías</h2>
        <form method="POST" action="{{ route('categorias.store') }}" class="mt-3 flex flex-wrap gap-2">@csrf
            <label for="nombre-categoria" class="sr-only">Nombre de la categoría</label>
            <input id="nombre-categoria" name="nombre" required maxlength="120" placeholder="Nombre de la categoría" class="min-h-11 rounded-lg border border-[#CBD5E1] px-3">
            <button class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD]">Agregar categoría</button>
        </form>
        @if ($categories->isNotEmpty())
            <details class="mt-4"><summary class="cursor-pointer text-sm font-semibold text-[#0F6CBD]">Editar categorías existentes</summary>
                <div class="mt-3 space-y-2">@foreach($categories as $category)
                    <form method="POST" action="{{ route('categorias.update', $category->id) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')
                        <label for="categoria-{{ $category->id }}" class="sr-only">Nombre de {{ $category->nombre }}</label>
                        <input id="categoria-{{ $category->id }}" name="nombre" value="{{ $category->nombre }}" required maxlength="120" class="min-h-11 rounded-lg border border-[#CBD5E1] px-3">
                        <button class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD]">Guardar</button>
                        <a href="{{ route('categorias.delete.confirm', $category->id) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[#B91C1C] px-4 text-sm font-semibold text-[#B91C1C] hover:bg-red-50" aria-label="Eliminar categoría {{ $category->nombre }}">Eliminar</a>
                    </form>
                @endforeach</div>
            </details>
        @endif
    </section>
    <section class="overflow-hidden rounded-xl border border-[#CBD5E1] bg-white">
        <form method="GET" class="flex flex-wrap gap-2 border-b border-[#CBD5E1] p-4">
            <label for="busqueda" class="sr-only">Buscar producto</label><input id="busqueda" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, SKU o código" class="min-h-11 flex-1 rounded-lg border border-[#CBD5E1] px-3">
            <label for="categoria" class="sr-only">Categoría</label><select id="categoria" name="categoria" class="min-h-11 rounded-lg border border-[#CBD5E1] px-3"><option value="">Todas las categorías</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) request('categoria') === (string) $category->id)>{{ $category->nombre }}</option>@endforeach</select>
            <button class="min-h-11 rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD]">Filtrar</button>
        </form>
        <p class="px-4 pt-3 text-xs text-[#64748B] sm:hidden">Desliza la tabla horizontalmente para ver todas las columnas y acciones.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabla de productos; desplázate horizontalmente para ver todas las columnas"><table class="w-full min-w-[1000px] text-left text-sm"><thead class="bg-[#F8FAFC] text-xs uppercase text-[#475569]"><tr><th class="p-3">Nombre</th><th class="p-3">SKU</th><th class="p-3">Código de barras</th><th class="p-3">Categoría</th><th class="p-3">Forma farmacéutica</th><th class="p-3">Concentración</th><th class="p-3">Controlado</th><th class="p-3">Mínimo</th><th class="p-3">Estado</th><th class="p-3">Acción</th></tr></thead><tbody class="divide-y divide-[#E2E8F0]">
            @forelse($products as $product)<tr><td class="p-3">{{ $product->nombre }}</td><td class="p-3">{{ $product->sku ?? '—' }}</td><td class="p-3">{{ $product->codigo_barras }}</td><td class="p-3">{{ $product->categoria }}</td><td class="p-3">{{ $product->forma_farmaceutica ?? '—' }}</td><td class="p-3">{{ $product->concentracion ?? '—' }}</td><td class="p-3">{{ $product->controlado ? 'Sí' : 'No' }}</td><td class="p-3">{{ $product->stock_minimo }}</td><td class="p-3">{{ $product->activo ? 'Activo' : 'Inactivo' }}</td><td class="p-3"><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD] focus:ring-offset-2" href="{{ route('productos.edit', $product->id) }}">Editar</a><form method="POST" action="{{ route('productos.status', $product->id) }}" class="mt-2">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $product->activo ? 0 : 1 }}"><button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#0F6CBD] px-4 text-sm font-semibold text-[#0F6CBD] hover:bg-[#E6F1FB] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD] focus:ring-offset-2" aria-label="{{ $product->activo ? 'Desactivar' : 'Reactivar' }} {{ $product->nombre }}">{{ $product->activo ? 'Desactivar' : 'Reactivar' }}</button></form></td></tr>@empty<tr><td colspan="10" class="p-6 text-center text-[#64748B]">No hay productos para mostrar.</td></tr>@endforelse
        </tbody></table></div><div class="p-4">{{ $products->links() }}</div>
    </section>
    <p class="mt-4"><a href="{{ route('existencias.index') }}" class="text-sm font-semibold text-[#0F6CBD] underline">Consultar y registrar existencias por ubicación</a></p>
</x-app-layout>

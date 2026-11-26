<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:150'], 'categoria' => ['nullable', 'integer', 'min:1']]);
        $categories = DB::table('categorias')->orderBy('nombre')->get();
        $products = DB::table('productos')->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->select('productos.*', 'categorias.nombre as categoria')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('productos.nombre', 'like', '%'.$request->query('q').'%')->orWhere('codigo_barras', 'like', '%'.$request->query('q').'%')->orWhere('sku', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('categoria'), fn ($q) => $q->where('categoria_id', $request->query('categoria')))
            ->orderBy('productos.nombre')->paginate(15)->withQueryString();

        return view('catalogo.index', compact('categories', 'products'));
    }

    public function create(): View
    {
        return view('catalogo.form', ['product' => null, ...$this->categoriasFormulario()]);
    }

    public function edit(int $id): View
    {
        $product = DB::table('productos')->where('id', $id)->first();
        abort_unless($product, 404);

        return view('catalogo.form', ['product' => $product, ...$this->categoriasFormulario()]);
    }

    private function categoriasFormulario(): array
    {
        [$families, $otherCategories] = DB::table('categorias')->orderBy('nombre')->get()
            ->partition(fn ($category) => in_array(Str::lower(Str::ascii($category->nombre)), ['medicamentos', 'dispositivos medicos', 'insumos dentales'], true));

        return compact('families', 'otherCategories');
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        if ($id !== null) {
            abort_unless(DB::table('productos')->where('id', $id)->exists(), 404);
        }
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')],
            'codigo_barras' => ['required', 'string', 'max:100', Rule::unique('productos', 'codigo_barras')->ignore($id)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('productos', 'sku')->ignore($id)],
            'precio_inicial' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'concentracion' => ['nullable', 'string', 'max:100'],
            'forma_farmaceutica' => ['nullable', 'string', 'max:100'],
            'controlado' => ['nullable', 'boolean'],
            'stock_minimo' => ['required', 'integer', 'regex:/\A(?:0|[1-9][0-9]*)\z/', 'min:0', 'max:4294967295'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'max.string' => 'El campo :attribute no puede superar :max caracteres.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'stock_minimo.regex' => 'Ingresa un número entero sin ceros al inicio, por ejemplo 1 en lugar de 01.',
            'min.numeric' => 'El campo :attribute no puede ser negativo.',
            'unique' => 'El valor indicado para :attribute ya está registrado.',
            'exists' => 'Selecciona una categoría válida.',
        ], ['categoria_id' => 'categoría', 'codigo_barras' => 'código de barras', 'stock_minimo' => 'stock mínimo', 'forma_farmaceutica' => 'forma farmacéutica']);
        $data['controlado'] = $request->boolean('controlado');
        DB::transaction(function () use ($data, $id): void {
            if ($id === null) {
                $data['sku'] = $data['sku'] ?? 'SKU-'.Str::uuid();
                $productId = DB::table('productos')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                $existing = DB::table('productos')->where('id', $id)->lockForUpdate()->first();
                abort_unless($existing, 404);
                $data['sku'] = $data['sku'] ?? $existing->sku ?? 'SKU-'.Str::uuid();
                if ((bool) $existing->controlado !== $data['controlado'] && DB::table('lotes')->where('producto_id', $id)->exists()) {
                    throw ValidationException::withMessages(['controlado' => 'No se puede cambiar la clasificación de un producto con lotes registrados.']);
                }
                DB::table('productos')->where('id', $id)->update([...$data, 'updated_at' => now()]);
                $productId = $id;
            }
            app(AuditLogger::class)->record($id === null ? 'product.created' : 'product.updated', details: ['product_id' => $productId], entity: 'productos', entityId: $productId);
        });

        return redirect()->route('productos.index')->with('status', 'Producto guardado.');
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['activo' => ['required', 'boolean']]);
        DB::transaction(function () use ($id, $data): void {
            $product = DB::table('productos')->where('id', $id)->lockForUpdate()->first();
            abort_unless($product, 404);
            $active = (bool) $data['activo'];
            if ((bool) $product->activo === $active) {
                return;
            }
            DB::table('productos')->where('id', $id)->update(['activo' => $active, 'updated_at' => now()]);
            app(AuditLogger::class)->record($active ? 'product.activated' : 'product.deactivated', details: ['product_id' => $id], entity: 'productos', entityId: $id);
        });

        return redirect()->route('productos.index')->with('status', 'Estado del producto actualizado.');
    }

    public function category(Request $request): RedirectResponse
    {
        $data = $request->validate(['nombre' => ['required', 'string', 'max:120', Rule::unique('categorias', 'nombre')]], ['nombre.unique' => 'Esta categoría ya está registrada.']);
        DB::transaction(function () use ($data): void {
            $id = DB::table('categorias')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('category.created', details: ['category_id' => $id], entity: 'categorias', entityId: $id);
        });

        return redirect()->route('productos.index')->with('status', 'Categoría creada.');
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('categorias')->where('id', $id)->exists(), 404);
        $data = $request->validate(['nombre' => ['required', 'string', 'max:120', Rule::unique('categorias', 'nombre')->ignore($id)]], ['nombre.unique' => 'Esta categoría ya está registrada.']);
        DB::transaction(function () use ($data, $id): void {
            DB::table('categorias')->where('id', $id)->update([...$data, 'updated_at' => now()]);
            app(AuditLogger::class)->record('category.updated', details: ['category_id' => $id], entity: 'categorias', entityId: $id);
        });

        return redirect()->route('productos.index')->with('status', 'Categoría actualizada.');
    }

    public function confirmCategoryDeletion(Request $request, int $id): View
    {
        $request->session()->forget('category_deletion_confirmed');
        $category = DB::table('categorias')->where('id', $id)->first();
        abort_unless($category, 404);
        $productCount = DB::table('productos')->where('categoria_id', $id)->count();

        return view('catalogo.eliminar-categoria', ['category' => $category, 'productCount' => $productCount, 'step' => 1]);
    }

    public function reviewCategoryDeletion(Request $request, int $id): View|RedirectResponse
    {
        $category = DB::table('categorias')->where('id', $id)->first();
        abort_unless($category, 404);
        if (DB::table('productos')->where('categoria_id', $id)->exists()) {
            return redirect()->route('productos.index')->withErrors(['category_delete' => 'No se puede eliminar una categoría que tiene productos asociados.']);
        }
        $request->session()->put('category_deletion_confirmed', $id);

        return view('catalogo.eliminar-categoria', ['category' => $category, 'productCount' => 0, 'step' => 2]);
    }

    public function deleteCategory(Request $request, int $id): RedirectResponse
    {
        if ($request->session()->pull('category_deletion_confirmed') !== $id) {
            return redirect()->route('productos.index')->withErrors(['category_delete' => 'Completa ambos pasos de confirmación antes de eliminar la categoría.']);
        }
        try {
            $deleted = DB::transaction(function () use ($id): bool {
                $category = DB::table('categorias')->where('id', $id)->lockForUpdate()->first();
                abort_unless($category, 404);
                if (DB::table('productos')->where('categoria_id', $id)->exists()) {
                    return false;
                }
                DB::table('categorias')->where('id', $id)->delete();
                app(AuditLogger::class)->record('category.deleted', details: ['category_id' => $id, 'nombre' => $category->nombre], entity: 'categorias', entityId: $id);

                return true;
            });
        } catch (QueryException $exception) {
            if (! DB::table('productos')->where('categoria_id', $id)->exists()) {
                throw $exception;
            }
            $deleted = false;
        }
        if (! $deleted) {
            return redirect()->route('productos.index')->withErrors(['category_delete' => 'No se puede eliminar una categoría que tiene productos asociados.']);
        }

        return redirect()->route('productos.index')->with('status', 'Categoría eliminada.');
    }
}

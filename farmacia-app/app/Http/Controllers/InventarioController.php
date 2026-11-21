<?php

namespace App\Http\Controllers;

use App\Services\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventarioController extends Controller
{
    public function index(Request $request, InventarioService $inventario): View
    {
        $filters = $request->validate(['producto_id' => ['nullable', 'integer', 'exists:productos,id'], 'establecimiento_id' => ['nullable', 'integer', 'exists:establecimientos,id'], 'estado' => ['nullable', 'in:vigentes,vencidos']]);
        $vencidos = ($filters['estado'] ?? 'vigentes') === 'vencidos';
        $products = DB::table('productos')->orderBy('nombre')->get();
        $sites = DB::table('establecimientos')->orderBy('nombre')->get();
        $query = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'existencias.establecimiento_id')
            ->select('existencias.*', 'productos.nombre as producto', 'productos.concentracion', 'productos.forma_farmaceutica', 'productos.activo', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'establecimientos.nombre as establecimiento')
            ->where('lotes.fecha_vencimiento', $vencidos ? '<' : '>=', today()->toDateString())
            ->orderBy('lotes.fecha_vencimiento')->orderBy('lotes.id');
        if (! empty($filters['producto_id'])) {
            $query->where('productos.id', $filters['producto_id']);
        }
        if (! empty($filters['establecimiento_id'])) {
            $query->where('establecimientos.id', $filters['establecimiento_id']);
        }
        $stocks = $query->paginate(20)->withQueryString();
        $totales = DB::table('productos')->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->leftJoin('lotes', 'lotes.producto_id', '=', 'productos.id')
            ->leftJoin('existencias', function ($join) use ($filters): void {
                $join->on('existencias.lote_id', '=', 'lotes.id');
                if (! empty($filters['establecimiento_id'])) {
                    $join->where('existencias.establecimiento_id', '=', $filters['establecimiento_id']);
                }
            })
            ->select('productos.id', 'productos.nombre', 'productos.stock_minimo', 'categorias.nombre as categoria')
            ->selectRaw("COALESCE(SUM(CASE WHEN productos.activo = 1 AND existencias.ubicacion = 'BODEGA' AND lotes.fecha_vencimiento >= ? THEN existencias.cantidad ELSE 0 END), 0) as bodega", [today()->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN productos.activo = 1 AND existencias.ubicacion = 'VITRINA' AND lotes.fecha_vencimiento >= ? THEN existencias.cantidad ELSE 0 END), 0) as vitrina", [today()->toDateString()])
            ->selectRaw('COUNT(DISTINCT CASE WHEN existencias.lote_id IS NOT NULL AND lotes.fecha_vencimiento >= ? THEN lotes.id END) as lotes', [today()->toDateString()])
            ->when(! empty($filters['producto_id']), fn ($q) => $q->where('productos.id', $filters['producto_id']))
            ->groupBy('productos.id', 'productos.nombre', 'productos.stock_minimo', 'categorias.nombre')
            ->orderBy('productos.nombre')->paginate(20, ['*'], 'pagina_productos')->withQueryString();
        $propuestas = [];
        if (! empty($filters['producto_id']) && ! empty($filters['establecimiento_id'])) {
            foreach (['BODEGA', 'VITRINA'] as $ubicacion) {
                $propuestas[$ubicacion] = $inventario->proponerLote((int) $filters['producto_id'], (int) $filters['establecimiento_id'], $ubicacion);
            }
        }

        $puedeTraspasar = $request->user()->hasPermission('inventario.traspasar');

        return view('inventario.index', compact('products', 'sites', 'stocks', 'totales', 'filters', 'propuestas', 'puedeTraspasar', 'vencidos'));
    }

    public function transferir(Request $request, InventarioService $inventario): RedirectResponse
    {
        $data = $request->validate([
            'lote_id' => ['required', 'integer', 'exists:lotes,id'],
            'establecimiento_id' => ['required', 'integer', 'exists:establecimientos,id'],
            'cantidad' => ['required', 'integer', 'regex:/\A[1-9][0-9]*\z/', 'min:1', 'max:4294967295'],
        ]);
        $inventario->traspasar((int) $data['lote_id'], (int) $data['establecimiento_id'], (int) $data['cantidad'], $request->user());

        return redirect()->route('inventario.index')->with('status', 'Traspaso registrado de bodega a vitrina.');
    }
}

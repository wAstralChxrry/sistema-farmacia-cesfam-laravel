<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoRequest;
use App\Services\AuditLogger;
use App\Services\PedidoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function index(): View
    {
        $pedidos = DB::table('pedidos')->join('establecimientos', 'establecimientos.id', '=', 'pedidos.establecimiento_id')
            ->join('users', 'users.id', '=', 'pedidos.usuario_id')
            ->select('pedidos.*', 'establecimientos.nombre as establecimiento', 'users.name as usuario')
            ->orderByDesc('pedidos.id')->paginate(20);

        return view('pedidos.index', compact('pedidos'));
    }

    public function create(Request $request, PedidoService $service): View
    {
        $input = $request->validate(['establecimiento' => ['nullable', 'integer', Rule::exists('establecimientos', 'id')]]);
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get();
        $productos = DB::table('productos')->where('activo', true)->orderBy('nombre')->get();
        $establecimiento = isset($input['establecimiento']) ? (int) $input['establecimiento'] : null;
        $configuracion = $establecimiento ? DB::table('configuracion_pedidos')->where('establecimiento_id', $establecimiento)->first() : null;
        $propuesta = $establecimiento ? $service->propuesta($establecimiento) : [];

        return view('pedidos.create', compact('establecimientos', 'productos', 'establecimiento', 'configuracion', 'propuesta'));
    }

    public function configure(Request $request): View
    {
        $input = $request->validate(['establecimiento' => ['nullable', 'integer', Rule::exists('establecimientos', 'id')]]);
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get();
        $establecimiento = isset($input['establecimiento']) ? (int) $input['establecimiento'] : null;
        $configuracion = $establecimiento ? DB::table('configuracion_pedidos')->where('establecimiento_id', $establecimiento)->first() : null;
        $productos = DB::table('productos')->leftJoin('stock_objetivos', function ($join) use ($establecimiento): void {
            $join->on('stock_objetivos.producto_id', '=', 'productos.id')->where('stock_objetivos.establecimiento_id', '=', $establecimiento);
        })->where('productos.activo', true)->select('productos.id', 'productos.nombre', 'productos.concentracion', 'productos.unidades_por_lote', 'stock_objetivos.stock_maximo')->orderBy('productos.nombre')->get();

        return view('pedidos.configure', compact('establecimientos', 'establecimiento', 'configuracion', 'productos'));
    }

    public function saveConfiguration(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'establecimiento_id' => ['required', 'integer', Rule::exists('establecimientos', 'id')],
            'porcentaje_critico' => ['required', 'integer', 'min:1', 'max:100'],
            'productos' => ['nullable', 'array', 'max:500'],
            'productos.*.id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')],
            'productos.*.stock_maximo' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'productos.*.unidades_por_lote' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            DB::table('establecimientos')->where('id', $data['establecimiento_id'])->lockForUpdate()->first();
            $productIds = collect($data['productos'] ?? [])->pluck('id')->unique()->sort()->values();
            $productos = DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            if ($productos->count() !== $productIds->count() || $productos->contains(fn ($producto) => ! $producto->activo)) {
                throw ValidationException::withMessages(['productos' => 'Hay productos inactivos o inexistentes. Actualiza la configuración.']);
            }
            DB::table('configuracion_pedidos')->updateOrInsert(['establecimiento_id' => $data['establecimiento_id']], ['porcentaje_critico' => $data['porcentaje_critico'], 'updated_at' => now(), 'created_at' => now()]);
            foreach ($data['productos'] ?? [] as $producto) {
                if (! empty($producto['stock_maximo'])) {
                    DB::table('stock_objetivos')->updateOrInsert(['establecimiento_id' => $data['establecimiento_id'], 'producto_id' => $producto['id']], ['stock_maximo' => $producto['stock_maximo'], 'updated_at' => now(), 'created_at' => now()]);
                } else {
                    DB::table('stock_objetivos')->where('establecimiento_id', $data['establecimiento_id'])->where('producto_id', $producto['id'])->delete();
                }
                DB::table('productos')->where('id', $producto['id'])->update(['unidades_por_lote' => $producto['unidades_por_lote'] ?? null, 'updated_at' => now()]);
            }
            app(AuditLogger::class)->record('order.configuration_updated', actor: $request->user(), entity: 'establecimientos', entityId: (int) $data['establecimiento_id']);
        });

        return redirect()->route('pedidos.create', ['establecimiento' => $data['establecimiento_id']])->with('status', 'Configuración guardada.');
    }

    public function store(StorePedidoRequest $request, PedidoService $service): RedirectResponse
    {
        $id = $service->emitir($request->validated(), $request->user());

        return redirect()->route('pedidos.show', $id)->with('status', 'Pedido registrado. Revisa la orden antes de enviarla.');
    }

    private function datosPedido(int $id): array
    {
        $pedido = DB::table('pedidos')->join('establecimientos', 'establecimientos.id', '=', 'pedidos.establecimiento_id')
            ->join('users', 'users.id', '=', 'pedidos.usuario_id')->where('pedidos.id', $id)
            ->select('pedidos.*', 'establecimientos.nombre as establecimiento', 'users.name as usuario')->first();
        abort_unless($pedido, 404);
        $detalles = DB::table('pedido_detalle')->join('productos', 'productos.id', '=', 'pedido_detalle.producto_id')
            ->where('pedido_id', $id)->select('pedido_detalle.*', 'productos.nombre', 'productos.concentracion')->orderBy('productos.nombre')->get();

        return compact('pedido', 'detalles');
    }

    public function show(int $id): View
    {
        return view('pedidos.show', $this->datosPedido($id));
    }

    public function pdf(int $id): Response
    {
        return Pdf::loadView('pedidos.pdf', $this->datosPedido($id))->stream('orden-pedido.pdf');
    }

    public function status(Request $request, int $id, PedidoService $service): RedirectResponse
    {
        $data = $request->validate(['estado' => ['required', Rule::in(['RECIBIDO', 'CANCELADO'])]]);
        $service->cambiarEstado($id, $data['estado'], $request->user());

        return redirect()->route('pedidos.show', $id)->with('status', 'Estado del pedido actualizado. Esta acción no modifica el stock.');
    }
}

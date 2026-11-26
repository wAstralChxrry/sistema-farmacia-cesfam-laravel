<?php

namespace App\Http\Controllers;

use App\Services\InventarioFisicoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarioFisicoController extends Controller
{
    public function index(): View
    {
        $sesiones = DB::table('inventarios_fisicos as i')->join('productos as p', 'p.id', '=', 'i.producto_id')
            ->join('establecimientos as e', 'e.id', '=', 'i.establecimiento_id')
            ->join('users as u', 'u.id', '=', 'i.creado_por')
            ->select('i.*', 'p.nombre as producto', 'e.nombre as establecimiento', 'u.name as creador')
            ->orderByDesc('i.id')->paginate(20);
        $productos = DB::table('productos')->orderBy('nombre')->get(['id', 'nombre', 'concentracion']);
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get(['id', 'nombre']);

        return view('inventario.fisico.index', compact('sesiones', 'productos', 'establecimientos'));
    }

    public function crear(Request $request, InventarioFisicoService $service): RedirectResponse
    {
        $data = $request->validate([
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')],
            'establecimiento_id' => ['required', 'integer', Rule::exists('establecimientos', 'id')],
            'ubicacion' => ['required', Rule::in(['BODEGA', 'VITRINA'])],
        ]);
        $id = $service->crear((int) $data['producto_id'], (int) $data['establecimiento_id'], $data['ubicacion'], $request->user());

        return redirect()->route('inventario.fisico.show', $id)->with('status', 'Toma creada. Registra solo los lotes efectivamente contados.');
    }

    public function show(int $id): View
    {
        return $this->ver($id, false);
    }

    public function revisar(int $id): View
    {
        return $this->ver($id, true);
    }

    private function ver(int $id, bool $revisar): View
    {
        $sesion = DB::table('inventarios_fisicos as i')->join('productos as p', 'p.id', '=', 'i.producto_id')
            ->join('establecimientos as e', 'e.id', '=', 'i.establecimiento_id')
            ->join('users as u', 'u.id', '=', 'i.creado_por')
            ->leftJoin('users as c', 'c.id', '=', 'i.confirmado_por')
            ->where('i.id', $id)->select('i.*', 'p.nombre as producto', 'p.concentracion', 'p.controlado', 'p.activo', 'e.nombre as establecimiento', 'u.name as creador', 'c.name as confirmador')->first();
        abort_unless($sesion, 404);
        $lineas = DB::table('inventario_fisico_detalles as d')->join('lotes as l', 'l.id', '=', 'd.lote_id')
            ->where('d.inventario_fisico_id', $id)->select('d.*', 'l.numero_lote', 'l.fecha_vencimiento')
            ->orderBy('l.fecha_vencimiento')->orderBy('l.id')->get();

        return view('inventario.fisico.show', compact('sesion', 'lineas', 'revisar'));
    }

    public function guardar(int $id, Request $request, InventarioFisicoService $service): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'lineas' => ['required', 'array', 'min:1', 'max:200'],
            'lineas.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'lineas.*.cantidad' => ['present', 'nullable', 'integer', 'regex:/\A(?:0|[1-9][0-9]*)\z/', 'min:0', 'max:4294967295'],
            'lineas.*.motivo' => ['nullable', 'string', 'max:255'],
            'lineas.*.es_perdida' => ['nullable', 'boolean'],
        ]);
        $service->guardar($id, (int) $data['revision'], $data['lineas'], $request->user());

        return redirect()->route('inventario.fisico.show', $id)->with('status', 'Conteo guardado. Revisa las diferencias antes de confirmar.');
    }

    public function confirmar(int $id, Request $request, InventarioFisicoService $service): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'integer', 'min:0']]);
        $service->confirmar($id, (int) $data['revision'], $request->user());

        return redirect()->route('inventario.fisico.show', $id)->with('status', 'Toma confirmada. Revisa las diferencias que requieren supervisión.');
    }
}

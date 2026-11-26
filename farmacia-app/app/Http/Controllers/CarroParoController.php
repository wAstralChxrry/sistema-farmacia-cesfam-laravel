<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\CarroParoService;
use App\Services\UnidosisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CarroParoController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:todos,bajo,vencido,por_vencer,vigente'],
            'carro' => ['nullable', 'in:todos,PARO,TRATAMIENTO'],
        ]);
        $today = today()->toDateString();
        $limit = today()->addDays(30)->toDateString();
        $saldos = DB::table('insumos_carro_paro')->whereNotNull('grupo_id')->groupBy('grupo_id')->select('grupo_id')
            ->selectRaw('SUM(CASE WHEN fecha_vencimiento >= ? THEN cantidad_actual ELSE 0 END) as disponible', [$today]);
        $base = DB::table('insumos_carro_paro')->leftJoin('carro_grupos as grupos', 'grupos.id', '=', 'insumos_carro_paro.grupo_id')
            ->leftJoinSub($saldos, 'saldos', 'saldos.grupo_id', '=', 'insumos_carro_paro.grupo_id');
        $query = clone $base;
        if (in_array($filters['carro'] ?? 'todos', ['PARO', 'TRATAMIENTO'], true)) {
            $query->where('insumos_carro_paro.tipo_carro', $filters['carro']);
        }
        if (! empty($filters['buscar'])) {
            $query->where('insumos_carro_paro.nombre', 'like', '%'.$filters['buscar'].'%');
        }
        match ($filters['estado'] ?? 'todos') {
            'bajo' => $query->whereRaw('COALESCE(saldos.disponible, insumos_carro_paro.cantidad_actual) < COALESCE(grupos.cantidad_minima, insumos_carro_paro.cantidad_minima)'),
            'vencido' => $query->where('cantidad_actual', '>', 0)->where('insumos_carro_paro.fecha_vencimiento', '<', $today),
            'por_vencer' => $query->where('cantidad_actual', '>', 0)->whereBetween('insumos_carro_paro.fecha_vencimiento', [$today, $limit]),
            'vigente' => $query->where('cantidad_actual', '>', 0)->where('insumos_carro_paro.fecha_vencimiento', '>', $limit)->whereRaw('COALESCE(saldos.disponible, insumos_carro_paro.cantidad_actual) >= COALESCE(grupos.cantidad_minima, insumos_carro_paro.cantidad_minima)'),
            default => null,
        };
        $insumos = $query->leftJoin('lotes', 'lotes.id', '=', 'insumos_carro_paro.lote_id')->leftJoin('establecimientos', 'establecimientos.id', '=', 'insumos_carro_paro.establecimiento_id')
            ->select('insumos_carro_paro.*', 'lotes.numero_lote', 'establecimientos.nombre as establecimiento', 'grupos.cantidad_minima as minimo_grupo', 'saldos.disponible as disponible_grupo')
            ->orderBy('insumos_carro_paro.nombre')->paginate(20, ['*'], 'pagina_insumos')->withQueryString();
        $resumenBase = (clone $base)->when(in_array($filters['carro'] ?? 'todos', ['PARO', 'TRATAMIENTO'], true), fn ($q) => $q->where('insumos_carro_paro.tipo_carro', $filters['carro']));
        $grupos = 'COUNT(DISTINCT insumos_carro_paro.grupo_id) + COUNT(DISTINCT CASE WHEN insumos_carro_paro.grupo_id IS NULL THEN insumos_carro_paro.id END) as total';
        $resumen = [
            'total' => (int) (clone $resumenBase)->selectRaw($grupos)->value('total'),
            'alerta' => (int) (clone $resumenBase)->where(fn ($q) => $q->whereRaw('COALESCE(saldos.disponible, insumos_carro_paro.cantidad_actual) < COALESCE(grupos.cantidad_minima, insumos_carro_paro.cantidad_minima)')->orWhere(fn ($expiry) => $expiry->where('insumos_carro_paro.cantidad_actual', '>', 0)->where('insumos_carro_paro.fecha_vencimiento', '<=', $limit)))->selectRaw($grupos)->value('total'),
            'vencimiento' => (int) (clone $resumenBase)->where('insumos_carro_paro.cantidad_actual', '>', 0)->where('insumos_carro_paro.fecha_vencimiento', '<=', $limit)->count(),
        ];
        $preparaciones = DB::table('unidosis')->join('productos', 'productos.id', '=', 'unidosis.producto_id')
            ->join('lotes', 'lotes.id', '=', 'unidosis.lote_id')->join('users', 'users.id', '=', 'unidosis.usuario_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'unidosis.establecimiento_id')
            ->select('unidosis.*', 'users.name as responsable', 'establecimientos.nombre as establecimiento')
            ->selectRaw('COALESCE(unidosis.producto_nombre, productos.nombre) as producto, COALESCE(unidosis.producto_concentracion, productos.concentracion) as concentracion, COALESCE(unidosis.lote_numero, lotes.numero_lote) as numero_lote')
            ->orderByDesc('unidosis.id')->paginate(10, ['*'], 'pagina_unidosis')->withQueryString();
        $productos = DB::table('productos')->where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'concentracion', 'forma_farmaceutica', 'controlado']);
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get(['id', 'nombre']);
        $puedeGestionar = $request->user()->hasPermission('carro.gestionar');
        $pendientesControlados = DB::table('unidosis_controladas_solicitudes as solicitud')
            ->join('productos', 'productos.id', '=', 'solicitud.producto_id')
            ->join('users', 'users.id', '=', 'solicitud.usuario_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'solicitud.establecimiento_id')
            ->where('solicitud.estado', 'PENDIENTE')
            ->when($puedeGestionar, fn ($q) => $q->where('solicitud.usuario_id', $request->user()->id))
            ->select('solicitud.*', 'productos.nombre as producto', 'productos.concentracion', 'users.name as responsable', 'establecimientos.nombre as establecimiento')
            ->orderBy('solicitud.id')->get();

        return view('carro.index', compact('filters', 'insumos', 'resumen', 'preparaciones', 'productos', 'establecimientos', 'puedeGestionar', 'pendientesControlados'));
    }

    public function crear(Request $request, CarroParoService $service): RedirectResponse
    {
        $data = $request->validate([
            'solicitud_id' => ['required', 'uuid'],
            'tipo_carro' => ['required', 'in:PARO,TRATAMIENTO'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'establecimiento_id' => ['required', 'integer', 'exists:establecimientos,id'],
            'ubicacion' => ['required', 'in:BODEGA,VITRINA'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'cantidad_minima' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $service->crear($data, $request->user());

        return redirect()->route('carro.index')->with('status', 'Traspaso desde inventario registrado por lote.');
    }

    public function reponer(int $id, Request $request, CarroParoService $service): RedirectResponse
    {
        $data = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
        ]);
        $service->reponer($id, (int) $data['cantidad'], $data['fecha_vencimiento'], $request->user());

        return redirect()->route('carro.index')->with('status', 'Reposición registrada.');
    }

    public function actualizar(int $id, Request $request, CarroParoService $service): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'cantidad_minima' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $service->actualizar($id, $data['nombre'], (int) $data['cantidad_minima'], $request->user());

        return redirect()->route('carro.index')->with('status', 'Datos del insumo actualizados.');
    }

    public function preparar(Request $request, UnidosisService $service): RedirectResponse
    {
        $data = $request->validate([
            'solicitud_id' => ['required', 'uuid'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'establecimiento_id' => ['required', 'integer', 'exists:establecimientos,id'],
            'ubicacion' => ['required', 'in:BODEGA,VITRINA'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $rotulos = $service->preparar($data, $request->user());

        if ($rotulos === []) {
            return redirect()->route('carro.index')->with('status', 'Solicitud registrada. La preparación requiere autorización del químico farmacéutico.');
        }

        return redirect()->route('carro.index')->with('status', 'Preparación registrada. Puedes imprimir sus rótulos.')->with('rotulos', $rotulos);
    }

    public function autorizarControlada(int $id, Request $request, UnidosisService $service): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        try {
            $rotulos = $service->autorizarControlada($id, $request->user(), $data['password']);
        } catch (ValidationException $exception) {
            app(AuditLogger::class)->record('unidosis.autorizacion_rechazada', actor: $request->user(), entity: 'unidosis_controladas_solicitudes', entityId: $id);
            throw $exception;
        }

        return redirect()->route('carro.index')->with('status', 'Preparación autorizada y registrada.')->with('rotulos', $rotulos);
    }

    public function cancelarControlada(int $id, Request $request, UnidosisService $service): RedirectResponse
    {
        $service->cancelarControlada($id, $request->user());

        return redirect()->route('carro.index')->with('status', 'Solicitud cancelada. El stock no fue modificado.');
    }

    public function ajustar(int $id, Request $request, CarroParoService $service): RedirectResponse
    {
        $data = $request->validate([
            'cantidad_actual' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'cantidad_anterior' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $service->ajustar($id, (int) $data['cantidad_actual'], $data['motivo'], $request->user(), (int) $data['cantidad_anterior']);

        return redirect()->route('carro.index')->with('status', 'Cantidad ajustada con motivo registrado.');
    }

    public function rotulo(int $id): View
    {
        $unidosis = DB::table('unidosis')->join('productos', 'productos.id', '=', 'unidosis.producto_id')
            ->join('lotes', 'lotes.id', '=', 'unidosis.lote_id')->join('users', 'users.id', '=', 'unidosis.usuario_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'unidosis.establecimiento_id')
            ->where('unidosis.id', $id)->select('unidosis.*', 'productos.forma_farmaceutica', 'users.name as responsable', 'establecimientos.nombre as establecimiento')
            ->selectRaw('COALESCE(unidosis.producto_nombre, productos.nombre) as producto, COALESCE(unidosis.producto_concentracion, productos.concentracion) as concentracion, COALESCE(unidosis.lote_numero, lotes.numero_lote) as numero_lote')->first();
        abort_unless($unidosis, 404);

        return view('carro.rotulo', compact('unidosis'));
    }
}

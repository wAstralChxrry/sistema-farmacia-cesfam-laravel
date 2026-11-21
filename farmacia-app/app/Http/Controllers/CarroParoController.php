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
        $query = DB::table('insumos_carro_paro');
        if (in_array($filters['carro'] ?? 'todos', ['PARO', 'TRATAMIENTO'], true)) {
            $query->where('tipo_carro', $filters['carro']);
        }
        if (! empty($filters['buscar'])) {
            $query->where('nombre', 'like', '%'.$filters['buscar'].'%');
        }
        match ($filters['estado'] ?? 'todos') {
            'bajo' => $query->whereColumn('cantidad_actual', '<', 'cantidad_minima'),
            'vencido' => $query->where('cantidad_actual', '>', 0)->where('fecha_vencimiento', '<', $today),
            'por_vencer' => $query->where('cantidad_actual', '>', 0)->whereBetween('fecha_vencimiento', [$today, $limit]),
            'vigente' => $query->where('cantidad_actual', '>', 0)->where('fecha_vencimiento', '>', $limit)->whereColumn('cantidad_actual', '>=', 'cantidad_minima'),
            default => null,
        };
        $insumos = $query->orderBy('nombre')->paginate(20, ['*'], 'pagina_insumos')->withQueryString();
        $resumen = [
            'total' => DB::table('insumos_carro_paro')->count(),
            'alerta' => DB::table('insumos_carro_paro')->where(fn ($q) => $q->whereColumn('cantidad_actual', '<', 'cantidad_minima')->orWhere(fn ($expiry) => $expiry->where('cantidad_actual', '>', 0)->where('fecha_vencimiento', '<=', $limit)))->count(),
            'vencimiento' => DB::table('insumos_carro_paro')->where('cantidad_actual', '>', 0)->where('fecha_vencimiento', '<=', $limit)->count(),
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
            'tipo_carro' => ['nullable', 'in:PARO,TRATAMIENTO'],
            'nombre' => ['required', 'string', 'max:120'],
            'cantidad_actual' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'cantidad_minima' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
        ]);
        $service->crear($data, $request->user());

        return redirect()->route('carro.index')->with('status', 'Insumo registrado.');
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
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $service->ajustar($id, (int) $data['cantidad_actual'], $data['motivo'], $request->user());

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

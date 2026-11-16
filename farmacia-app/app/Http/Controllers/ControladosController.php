<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\AuditLogger;
use App\Services\AutorizacionControladosService;
use App\Services\ComprobanteSimuladoService;
use App\Services\DescuadreControladosService;
use App\Services\LibroControladosService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ControladosController extends Controller
{
    private function basePendientes(): Builder
    {
        return DB::table('dispensaciones')->join('pacientes', 'pacientes.id', '=', 'dispensaciones.paciente_id')
            ->join('recetas', 'recetas.id', '=', 'dispensaciones.receta_id')
            ->join('users', 'users.id', '=', 'dispensaciones.usuario_id')
            ->where('dispensaciones.estado', 'PENDIENTE_AUTORIZACION')
            ->select('dispensaciones.*', 'pacientes.nombre as paciente', 'pacientes.rut as rut', 'recetas.numero as receta', 'recetas.tipo as tipo_receta', 'users.name as registrador');
    }

    public function pendientes(): View
    {
        $pendientes = $this->basePendientes()->orderBy('dispensaciones.fecha_hora')->paginate(20);
        $descuadres = app(DescuadreControladosService::class)->consultar();
        $alertasLibro = $this->alertasLibro();

        return view('controlados.pendientes', compact('pendientes', 'descuadres', 'alertasLibro'));
    }

    private function alertasLibro()
    {
        return DB::table('alertas')->join('productos', 'productos.id', '=', 'alertas.producto_id')
            ->where('alertas.tipo', 'DESCUADRE_LIBRO')->where('alertas.estado', 'ACTIVA')
            ->select('alertas.fecha_generacion', 'alertas.mensaje', 'productos.nombre as producto')
            ->orderByDesc('alertas.id')->limit(20)->get();
    }

    public function detalle(int $id): View
    {
        $dispensacion = $this->basePendientes()->where('dispensaciones.id', $id)->first();
        abort_unless($dispensacion, 404);
        $detalles = DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('dispensacion_detalle.dispensacion_id', $id)
            ->select('productos.nombre as producto', 'productos.controlado', 'lotes.numero_lote', 'dispensacion_detalle.cantidad')->get();

        return view('controlados.detalle', compact('dispensacion', 'detalles'));
    }

    public function autorizar(int $id, Request $request, AutorizacionControladosService $servicio, ComprobanteSimuladoService $comprobante): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        try {
            $servicio->autorizar($id, $request->user(), $data['password']);
        } catch (ValidationException $exception) {
            app(AuditLogger::class)->record('controlados.autorizacion_rechazada', actor: $request->user(), entity: 'dispensaciones', entityId: $id);
            throw $exception;
        }
        if (config('dispensacion.comprobante_simulado')) {
            try {
                $comprobante->emitir($id, $request->user());
            } catch (\Throwable $exception) {
                report($exception);

                return redirect()->route('mostrador.show', $id)->withErrors(['comprobante' => 'La entrega fue autorizada; no se pudo generar el comprobante simulado. Puedes reintentarlo.']);
            }
        }

        return redirect()->route('mostrador.show', $id)->with('status', 'Dispensación autorizada.');
    }

    public function libro(Request $request, DescuadreControladosService $descuadresService): View
    {
        $registros = DB::table('libro_controlados as libro')->join('productos', 'productos.id', '=', 'libro.producto_id')
            ->join('lotes', 'lotes.id', '=', 'libro.lote_id')->join('users', 'users.id', '=', 'libro.qf_usuario_id')
            ->leftJoin('dispensacion_detalle', 'dispensacion_detalle.id', '=', 'libro.dispensacion_detalle_id')
            ->leftJoin('dispensaciones', 'dispensaciones.id', '=', 'dispensacion_detalle.dispensacion_id')
            ->leftJoin('pacientes', 'pacientes.id', '=', 'dispensaciones.paciente_id')
            ->leftJoin('recetas', 'recetas.id', '=', 'dispensaciones.receta_id')
            ->leftJoin('unidosis_libro_controlados', 'unidosis_libro_controlados.libro_id', '=', 'libro.id')
            ->leftJoin('controlados_conciliaciones as conciliacion', 'conciliacion.libro_id', '=', 'libro.id')
            ->leftJoin('remesa_detalle as remesa_detalle_conciliacion', 'remesa_detalle_conciliacion.id', '=', 'conciliacion.remesa_detalle_id')
            ->leftJoin('remesas as remesa_conciliacion', 'remesa_conciliacion.id', '=', 'remesa_detalle_conciliacion.remesa_id')
            ->select('libro.*', 'productos.nombre as producto', 'lotes.numero_lote', 'users.name as responsable', 'pacientes.nombre as paciente', 'recetas.numero as receta', 'unidosis_libro_controlados.unidosis_id', 'conciliacion.motivo as motivo_conciliacion', 'remesa_conciliacion.guia_despacho as guia_conciliacion')
            ->orderByDesc('libro.id')->paginate(20);
        $descuadres = $request->user()->role === UserRole::QuimicoFarmaceutico ? $descuadresService->consultar() : collect();
        $alertasLibro = $request->user()->role === UserRole::QuimicoFarmaceutico ? $this->alertasLibro() : collect();

        $aperturas = DB::table('controlados_aperturas')->join('productos', 'productos.id', '=', 'controlados_aperturas.producto_id')->join('users', 'users.id', '=', 'controlados_aperturas.qf_usuario_id')->select('controlados_aperturas.*', 'productos.nombre as producto', 'users.name as responsable')->orderByDesc('controlados_aperturas.id')->get();
        $sinApertura = $request->user()->role === UserRole::QuimicoFarmaceutico
            ? DB::table('productos')->where('controlado', true)->whereNotExists(fn ($q) => $q->selectRaw('1')->from('controlados_aperturas')->whereColumn('controlados_aperturas.producto_id', 'productos.id'))->whereNotExists(fn ($q) => $q->selectRaw('1')->from('libro_controlados')->whereColumn('libro_controlados.producto_id', 'productos.id'))->orderBy('nombre')->get(['id', 'nombre']) : collect();
        $remesasConciliables = $request->user()->role === UserRole::QuimicoFarmaceutico
            ? DB::table('remesa_detalle')->join('remesas', 'remesas.id', '=', 'remesa_detalle.remesa_id')->join('lotes', 'lotes.id', '=', 'remesa_detalle.lote_id')->where('remesas.estado', 'CONFIRMADA')->select('remesa_detalle.id', 'remesas.guia_despacho', 'lotes.producto_id', 'lotes.numero_lote')->orderByDesc('remesa_detalle.id')->get()->groupBy('producto_id') : collect();
        $lotesConciliables = $request->user()->role === UserRole::QuimicoFarmaceutico
            ? DB::table('lotes')->whereIn('producto_id', $descuadres->pluck('producto_id'))->orderBy('numero_lote')->get(['id', 'producto_id', 'numero_lote'])->groupBy('producto_id') : collect();

        return view('controlados.libro', compact('registros', 'descuadres', 'alertasLibro', 'aperturas', 'sinApertura', 'remesasConciliables', 'lotesConciliables'));
    }

    public function conciliar(Request $request, LibroControladosService $servicio): RedirectResponse
    {
        $data = $request->validate(['producto_id' => ['required', 'integer'], 'lote_id' => ['required', 'integer', 'min:1'], 'saldo_esperado' => ['required', 'integer', 'min:0'], 'stock_esperado' => ['required', 'integer', 'between:0,2147483647'], 'motivo' => ['required', 'string', 'max:255'], 'remesa_detalle_id' => ['nullable', 'integer', 'min:1'], 'password' => ['required', 'string']]);
        $servicio->conciliar((int) $data['producto_id'], (int) $data['lote_id'], (int) $data['saldo_esperado'], (int) $data['stock_esperado'], $data['motivo'], isset($data['remesa_detalle_id']) ? (int) $data['remesa_detalle_id'] : null, $request->user(), $data['password']);

        return redirect()->route('controlled-ledger.index')->with('status', 'Conciliación registrada en el libro.');
    }

    public function apertura(Request $request, LibroControladosService $servicio): RedirectResponse
    {
        $data = $request->validate(['producto_id' => ['required', 'integer'], 'saldo' => ['required', 'integer', 'between:0,2147483647'], 'observacion' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $servicio->abrir((int) $data['producto_id'], (int) $data['saldo'], $data['observacion'], $request->user(), $data['password']);

        return redirect()->route('controlled-ledger.index')->with('status', 'Saldo inicial registrado.');
    }

    public function correccion(int $id): View
    {
        $registro = DB::table('libro_controlados as libro')->join('productos', 'productos.id', '=', 'libro.producto_id')
            ->join('lotes', 'lotes.id', '=', 'libro.lote_id')->where('libro.id', $id)
            ->select('libro.*', 'productos.nombre as producto', 'lotes.numero_lote')->first();
        abort_unless($registro, 404);

        return view('controlados.correccion', compact('registro'));
    }

    public function corregir(int $id, Request $request, LibroControladosService $servicio): RedirectResponse
    {
        $data = $request->validate(['ajuste' => ['required', 'integer', 'not_in:0', 'between:-2147483647,2147483647'], 'motivo' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $servicio->corregir($id, (int) $data['ajuste'], $data['motivo'], $request->user(), $data['password']);

        return redirect()->route('controlled-ledger.index')->with('status', 'Corrección registrada en el libro.');
    }
}

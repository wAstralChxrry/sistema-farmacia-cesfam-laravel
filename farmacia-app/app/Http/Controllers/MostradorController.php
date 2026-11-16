<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Rules\ChileanRut;
use App\Services\AuditLogger;
use App\Services\ComprobanteSimuladoService;
use App\Services\DispensacionService;
use App\Services\RespaldoTerceroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MostradorController extends Controller
{
    public function index(Request $request): View
    {
        $paciente = $request->session()->has('mostrador.paciente_id') ? DB::table('pacientes')->where('id', $request->session()->get('mostrador.paciente_id'))->first() : null;
        $recetas = $paciente ? DB::table('recetas')->where('paciente_id', $paciente->id)->where('fecha_emision', '<=', today())->where('vigente_hasta', '>=', today())->orderBy('vigente_hasta')->get() : collect();
        $vendedor = $request->user()->role === UserRole::Vendedor;
        if ($vendedor) {
            $recetas = $recetas->where('tipo', 'ESTANDAR');
        }
        $cuotas = $paciente ? DB::table('cuotas_paciente')->join('productos', 'productos.id', '=', 'cuotas_paciente.producto_id')
            ->join('programas_salud', 'programas_salud.id', '=', 'cuotas_paciente.programa_id')
            ->where('paciente_id', $paciente->id)->where('periodo', now()->format('Y-m'))
            ->when($vendedor, fn ($query) => $query->where('productos.controlado', false))
            ->select('cuotas_paciente.*', 'productos.nombre as producto', 'programas_salud.nombre as programa')->get() : collect();
        $productos = DB::table('productos')->when($vendedor, fn ($query) => $query->where('controlado', false))->orderBy('nombre')->get();
        $detalleRecetas = $paciente ? DB::table('receta_productos')->join('productos', 'productos.id', '=', 'receta_productos.producto_id')->whereIn('receta_id', $recetas->pluck('id'))->when($vendedor, fn ($query) => $query->where('productos.controlado', false))->select('receta_id', 'productos.nombre', 'productos.concentracion')->get()->groupBy('receta_id') : collect();
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get();
        $propuestas = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->where('existencias.cantidad', '>', 0)->where('lotes.fecha_vencimiento', '>=', today()->toDateString())
            ->when($vendedor, fn ($query) => $query->where('productos.controlado', false))
            ->select('lotes.producto_id', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'existencias.establecimiento_id', 'existencias.ubicacion', 'existencias.cantidad')
            ->orderBy('lotes.fecha_vencimiento')->orderBy('lotes.id')->orderByDesc('existencias.ubicacion')->get()->unique(fn ($item) => $item->producto_id.':'.$item->establecimiento_id)->values();
        $solicitudId = (string) Str::uuid();

        return view('mostrador.index', compact('paciente', 'recetas', 'cuotas', 'productos', 'establecimientos', 'propuestas', 'solicitudId', 'detalleRecetas'));
    }

    public function registrarProductosReceta(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate(['productos' => ['required', 'array', 'min:1', 'max:50'], 'productos.*' => ['required', 'integer', 'distinct', 'exists:productos,id']]);
        DB::transaction(function () use ($id, $request, $data): void {
            $receta = DB::table('recetas')->where('id', $id)->where('paciente_id', $request->session()->get('mostrador.paciente_id'))->lockForUpdate()->first();
            abort_unless($receta, 404);
            if (DB::table('receta_productos')->where('receta_id', $id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['receta' => 'La receta ya tiene detalle y no puede modificarse desde aquí.']);
            }
            foreach ($data['productos'] as $producto) {
                DB::table('receta_productos')->insert(['receta_id' => $id, 'producto_id' => $producto]);
            }
            app(AuditLogger::class)->record('receta.productos_registrados', details: ['productos' => array_map('intval', $data['productos'])], actor: $request->user(), entity: 'recetas', entityId: $id);
        });

        return redirect()->route('mostrador.index')->with('status', 'Medicamentos de la receta registrados.');
    }

    public function buscar(Request $request): RedirectResponse
    {
        $request->session()->forget('mostrador.paciente_id');
        $data = $request->validate(['rut' => ['required', 'string', 'max:12', new ChileanRut]]);
        $paciente = DB::table('pacientes')->where('rut', ChileanRut::normalize($data['rut']))->first();
        if (! $paciente) {
            return redirect()->route('mostrador.index')->with('paciente_no_encontrado', true);
        }
        $request->session()->put('mostrador.paciente_id', $paciente->id);

        return redirect()->route('mostrador.index');
    }

    public function store(Request $request, DispensacionService $service, ComprobanteSimuladoService $comprobante): RedirectResponse
    {
        try {
            $id = $service->registrar($request->all(), $request->user());
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 403) {
                app(AuditLogger::class)->record('authorization.denied', details: ['motivo' => 'dispensacion_no_autorizada'], actor: $request->user());
            }
            throw $exception;
        }

        if (DB::table('dispensaciones')->where('id', $id)->where('estado', 'CONFIRMADA')->exists() && config('dispensacion.comprobante_simulado')) {
            try {
                $comprobante->emitir($id, $request->user());
            } catch (\Throwable $exception) {
                report($exception);

                return redirect()->route('mostrador.show', $id)->withErrors(['comprobante' => 'La dispensación quedó registrada, pero no se pudo emitir el comprobante simulado. Puedes reintentarlo desde esta pantalla.']);
            }
        }

        return redirect()->route('mostrador.show', $id);
    }

    public function emitir(int $id, Request $request, ComprobanteSimuladoService $comprobante): RedirectResponse
    {
        try {
            $comprobante->emitir($id, $request->user());
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 403) {
                app(AuditLogger::class)->record('authorization.denied', details: ['motivo' => 'comprobante_restringido'], actor: $request->user(), entity: 'dispensaciones', entityId: $id);
            }
            throw $exception;
        }

        return redirect()->route('mostrador.show', $id)->with('status', 'Comprobante simulado emitido.');
    }

    public function show(int $id, Request $request): View
    {
        $dispensacion = DB::table('dispensaciones')->join('pacientes', 'pacientes.id', '=', 'dispensaciones.paciente_id')
            ->join('recetas', 'recetas.id', '=', 'dispensaciones.receta_id')
            ->where('dispensaciones.id', $id)
            ->select('dispensaciones.*', 'pacientes.nombre as paciente', 'pacientes.rut as rut', 'recetas.numero as receta', 'recetas.tipo as tipo_receta')->first();
        abort_unless($dispensacion, 404);
        $restringida = $dispensacion->tipo_receta === 'RETENCION' || DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('dispensacion_detalle.dispensacion_id', $id)->where('productos.controlado', true)->exists();
        if ($request->user()->role === UserRole::Vendedor && $restringida) {
            app(AuditLogger::class)->record('authorization.denied', details: ['motivo' => 'dispensacion_restringida'], actor: $request->user(), entity: 'dispensaciones', entityId: $id);
            abort(403);
        }
        $detalles = DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('dispensacion_id', $id)
            ->select('dispensacion_detalle.*', 'productos.nombre as producto', 'lotes.numero_lote')->get();
        $boleta = $dispensacion->folio_simulado;
        $tercero = $request->user()->role === UserRole::TecnicoFarmacia ? DB::table('terceros_retiro')->where('dispensacion_id', $id)->first() : null;

        return view('mostrador.show', compact('dispensacion', 'detalles', 'boleta', 'tercero'));
    }

    public function documentoTercero(int $id, Request $request): StreamedResponse
    {
        if ($request->user()->role !== UserRole::TecnicoFarmacia) {
            app(AuditLogger::class)->record('authorization.denied', details: ['motivo' => 'documento_tercero_restringido'], actor: $request->user(), entity: 'dispensaciones', entityId: $id);
            abort(403);
        }
        $tercero = DB::table('terceros_retiro')->where('dispensacion_id', $id)->first(['documento_ruta', 'documento_disco']);
        abort_unless($tercero && $tercero->documento_ruta, 404);
        $disco = RespaldoTerceroService::disco($tercero->documento_disco);
        abort_unless(Storage::disk($disco)->exists($tercero->documento_ruta), 404);
        app(AuditLogger::class)->record('tercero.documento_consultado', actor: $request->user(), entity: 'dispensaciones', entityId: $id);

        return Storage::disk($disco)->download($tercero->documento_ruta);
    }

    public function historialTerceros(): View
    {
        $retiros = DB::table('terceros_retiro')->join('dispensaciones', 'dispensaciones.id', '=', 'terceros_retiro.dispensacion_id')
            ->join('pacientes', 'pacientes.id', '=', 'dispensaciones.paciente_id')
            ->select('dispensaciones.id', 'dispensaciones.fecha_hora', 'dispensaciones.estado', 'pacientes.nombre as paciente', 'terceros_retiro.nombre as tercero', 'terceros_retiro.relacion')
            ->orderByDesc('dispensaciones.id')->paginate(20);

        return view('mostrador.terceros', compact('retiros'));
    }
}

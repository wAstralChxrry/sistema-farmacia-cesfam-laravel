<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Rules\ChileanRut;
use App\Services\AuditLogger;
use App\Services\ComprobanteSimuladoService;
use App\Services\DispensacionService;
use App\Services\RespaldoTerceroService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
        $recetasDetalle = $paciente && ! $vendedor
            ? DB::table('recetas')->where('paciente_id', $paciente->id)->orderByDesc('fecha_emision')->orderByDesc('id')->get()
            : $recetas;
        $cuotas = $paciente ? DB::table('cuotas_paciente')->join('productos', 'productos.id', '=', 'cuotas_paciente.producto_id')
            ->join('programas_salud', 'programas_salud.id', '=', 'cuotas_paciente.programa_id')
            ->where('paciente_id', $paciente->id)->where('periodo', now()->format('Y-m'))
            ->when($vendedor, fn ($query) => $query->where('productos.controlado', false))
            ->select('cuotas_paciente.*', 'productos.nombre as producto', 'programas_salud.nombre as programa')->get() : collect();
        $productos = DB::table('productos')->where('activo', true)->when($vendedor, fn ($query) => $query->where('controlado', false))->orderBy('nombre')->get();
        $programas = $vendedor ? collect() : DB::table('programas_salud')->whereIn('codigo', config('dispensacion.programas_gratuidad', []))->orderBy('nombre')->get();
        $detalleRecetas = $paciente ? DB::table('receta_productos')->join('productos', 'productos.id', '=', 'receta_productos.producto_id')->whereIn('receta_id', $recetasDetalle->pluck('id'))->when($vendedor, fn ($query) => $query->where('productos.controlado', false))->select('receta_id', 'productos.id as producto_id', 'productos.nombre', 'productos.concentracion', 'productos.activo')->get()->groupBy('receta_id') : collect();
        $recetasConDispensacion = $paciente ? DB::table('dispensaciones')->whereIn('receta_id', $recetasDetalle->pluck('id'))->distinct()->pluck('receta_id') : collect();
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get();
        $propuestas = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->where('existencias.cantidad', '>', 0)->where('lotes.fecha_vencimiento', '>=', today()->toDateString())
            ->when($vendedor, fn ($query) => $query->where('productos.controlado', false))
            ->select('lotes.producto_id', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'existencias.establecimiento_id', 'existencias.ubicacion', 'existencias.cantidad')
            ->orderBy('lotes.fecha_vencimiento')->orderBy('lotes.id')->orderByDesc('existencias.ubicacion')->get()->unique(fn ($item) => $item->producto_id.':'.$item->establecimiento_id)->values();
        $solicitudId = (string) Str::uuid();

        return view('mostrador.index', compact('paciente', 'recetas', 'recetasDetalle', 'cuotas', 'productos', 'programas', 'establecimientos', 'propuestas', 'solicitudId', 'detalleRecetas', 'recetasConDispensacion'));
    }

    public function registrarCuota(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'paciente_id' => ['required', 'integer', 'min:1'],
            'programa_id' => ['required', 'integer', 'min:1'],
            'producto_id' => ['required', 'integer', 'min:1'],
            'periodo' => ['required', 'date_format:Y-m', Rule::in([now()->format('Y-m')])],
            'cantidad_mensual' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        if ((int) $data['paciente_id'] !== (int) $request->session()->get('mostrador.paciente_id')) {
            throw ValidationException::withMessages(['paciente_id' => 'El paciente seleccionado cambió. Vuelve a buscarlo antes de registrar la cuota.']);
        }
        $key = [
            'paciente_id' => (int) $data['paciente_id'], 'programa_id' => (int) $data['programa_id'],
            'producto_id' => (int) $data['producto_id'], 'periodo' => $data['periodo'],
        ];

        try {
            DB::transaction(function () use ($key, $data, $request): void {
                $patient = DB::table('pacientes')->where('id', $key['paciente_id'])->first();
                $product = DB::table('productos')->where('id', $key['producto_id'])->lockForUpdate()->first();
                $program = DB::table('programas_salud')->where('id', $key['programa_id'])->first();
                if (! $patient || ! $product || ! $product->activo || ! $program || ! in_array($program->codigo, config('dispensacion.programas_gratuidad', []), true)) {
                    throw ValidationException::withMessages(['cuota' => 'Selecciona un paciente, producto activo y programa válidos.']);
                }
                if (DB::table('cuotas_paciente')->where($key)->exists()) {
                    throw ValidationException::withMessages(['cuota' => 'Ya existe una cuota para este paciente, producto, programa y período.']);
                }
                $id = DB::table('cuotas_paciente')->insertGetId([...$key, 'cantidad_mensual' => (int) $data['cantidad_mensual'], 'cantidad_usada' => 0]);
                app(AuditLogger::class)->record('cuota.created', details: ['programa_id' => $key['programa_id'], 'producto_id' => $key['producto_id'], 'periodo' => $key['periodo'], 'cantidad_mensual' => (int) $data['cantidad_mensual']], actor: $request->user(), entity: 'cuotas_paciente', entityId: $id);
            });
        } catch (QueryException $exception) {
            if (DB::table('cuotas_paciente')->where($key)->exists()) {
                throw ValidationException::withMessages(['cuota' => 'Ya existe una cuota para este paciente, producto, programa y período.']);
            }
            throw $exception;
        }

        return redirect()->route('mostrador.index')->with('status', 'Cuota mensual registrada.');
    }

    public function registrarProductosReceta(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate(['productos' => ['required', 'array', 'min:1', 'max:50'], 'productos.*' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')->where('activo', true)]]);
        DB::transaction(function () use ($id, $request, $data): void {
            $receta = DB::table('recetas')->where('id', $id)->where('paciente_id', $request->session()->get('mostrador.paciente_id'))->lockForUpdate()->first();
            abort_unless($receta, 404);
            if (DB::table('dispensaciones')->where('receta_id', $id)->exists()) {
                throw ValidationException::withMessages(['receta' => 'No se puede cambiar el detalle de una receta con dispensaciones registradas, incluidas las pendientes.']);
            }
            $productIds = collect($data['productos'])->map(fn ($producto) => (int) $producto)->sort()->values();
            $products = DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== $productIds->count() || $products->contains(fn ($product) => ! $product->activo)) {
                throw ValidationException::withMessages(['productos' => 'Uno o más productos están inactivos o ya no existen. Actualiza la página.']);
            }
            $anteriores = DB::table('receta_productos')->where('receta_id', $id)->orderBy('producto_id')->pluck('producto_id')->map(fn ($producto) => (int) $producto)->all();
            $nuevos = $productIds->all();
            if ($anteriores === $nuevos) {
                return;
            }
            DB::table('receta_productos')->where('receta_id', $id)->delete();
            foreach ($data['productos'] as $producto) {
                DB::table('receta_productos')->insert(['receta_id' => $id, 'producto_id' => $producto]);
            }
            app(AuditLogger::class)->record($anteriores === [] ? 'receta.productos_registrados' : 'receta.productos_actualizados', details: ['productos_anteriores' => $anteriores, 'productos_nuevos' => $nuevos], actor: $request->user(), entity: 'recetas', entityId: $id);
        });

        return redirect()->route('mostrador.index')->with('status', 'Medicamentos de la receta registrados.');
    }

    public function registrarReceta(Request $request): RedirectResponse
    {
        $pacienteId = $request->session()->get('mostrador.paciente_id');
        abort_unless($pacienteId && DB::table('pacientes')->where('id', $pacienteId)->exists(), 404);
        $data = $request->validate([
            'paciente_id' => ['required', 'integer', 'min:1'],
            'numero' => ['required', 'string', 'max:30', 'unique:recetas,numero'],
            'prescriptor' => ['required', 'string', 'max:100'],
            'tipo' => ['required', 'in:ESTANDAR,RETENCION'],
            'fecha_emision' => ['required', 'date_format:Y-m-d'],
            'vigente_hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_emision'],
        ]);
        if ((int) $data['paciente_id'] !== (int) $pacienteId) {
            throw ValidationException::withMessages(['paciente_id' => 'El paciente seleccionado cambió. Vuelve a buscarlo antes de registrar la receta.']);
        }
        try {
            DB::transaction(function () use ($data, $pacienteId, $request): void {
                $id = DB::table('recetas')->insertGetId([...$data, 'paciente_id' => $pacienteId]);
                app(AuditLogger::class)->record('receta.created', actor: $request->user(), entity: 'recetas', entityId: $id);
            });
        } catch (QueryException $exception) {
            if (DB::table('recetas')->where('numero', $data['numero'])->exists()) {
                throw ValidationException::withMessages(['numero' => 'Ya existe una receta con este número.']);
            }
            throw $exception;
        }

        return redirect()->route('mostrador.index')->with('status', 'Receta registrada. Completa su detalle de medicamentos.');
    }

    public function buscar(Request $request): RedirectResponse|JsonResponse
    {
        $request->session()->forget('mostrador.paciente_id');
        $data = $request->validate(['rut' => ['required', 'string', 'max:12', new ChileanRut]]);
        $coincidencias = DB::table('pacientes')->whereIn('rut', $this->variantesRut($data['rut']))->limit(2)->get();
        if ($coincidencias->count() > 1) {
            throw ValidationException::withMessages(['rut' => 'Existen registros duplicados para este RUT. Solicita su revisión antes de continuar.']);
        }
        $paciente = $coincidencias->first();
        if (! $paciente) {
            if ($request->expectsJson()) {
                $request->session()->flash('paciente_no_encontrado', true);
                $request->session()->flashInput($data);

                return response()->json(['encontrado' => false]);
            }

            return redirect()->route('mostrador.index')->withInput($data)->with('paciente_no_encontrado', true);
        }
        $request->session()->put('mostrador.paciente_id', $paciente->id);

        if ($request->expectsJson()) {
            return response()->json(['encontrado' => true]);
        }

        return redirect()->route('mostrador.index');
    }

    public function registrarPaciente(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rut' => ['required', 'string', 'max:12', new ChileanRut],
            'nombre' => ['required', 'string', 'max:100'],
            'telefono' => ['required', 'string', 'regex:/\A9 [0-9]{4} [0-9]{4}\z/'],
        ], [
            'telefono.regex' => 'Ingresa el teléfono con el formato 9 1234 5678.',
        ]);
        $variantes = $this->variantesRut($data['rut']);
        $data['rut'] = $variantes[0];
        $data['nombre'] = trim($data['nombre']);
        $data['telefono'] = trim($data['telefono']);
        if ($data['nombre'] === '' || $data['telefono'] === '') {
            throw ValidationException::withMessages(['nombre' => 'Ingresa nombre y teléfono del paciente.']);
        }
        if (DB::table('pacientes')->whereIn('rut', $variantes)->exists()) {
            throw ValidationException::withMessages(['rut' => 'Este paciente ya está registrado. Búscalo por su RUT.']);
        }
        try {
            $id = DB::transaction(function () use ($data, $request): int {
                $id = DB::table('pacientes')->insertGetId($data);
                app(AuditLogger::class)->record('paciente.created', actor: $request->user(), entity: 'pacientes', entityId: $id);

                return $id;
            });
        } catch (QueryException $exception) {
            if (DB::table('pacientes')->whereIn('rut', $variantes)->exists()) {
                throw ValidationException::withMessages(['rut' => 'Este paciente ya está registrado. Búscalo por su RUT.']);
            }
            throw $exception;
        }
        $request->session()->put('mostrador.paciente_id', $id);

        return redirect()->route('mostrador.index')->with('status', 'Paciente registrado.');
    }

    /** @return list<string> */
    private function variantesRut(string $rut): array
    {
        [$cuerpo, $digito] = explode('-', ChileanRut::normalize($rut), 2);
        if (strlen($cuerpo) === 8 && str_starts_with($cuerpo, '0')) {
            $cuerpo = substr($cuerpo, 1);
        }
        $canonico = $cuerpo.'-'.$digito;

        return strlen($cuerpo) === 7 ? [$canonico, '0'.$canonico] : [$canonico];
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

    public function imprimir(int $id, Request $request): View
    {
        $datos = $this->show($id, $request)->getData();
        abort_unless($datos['dispensacion']->estado === 'CONFIRMADA' && $datos['boleta'], 404);
        app(AuditLogger::class)->record('comprobante.consultado_para_impresion', actor: $request->user(), entity: 'dispensaciones', entityId: $id);

        return view('mostrador.imprimir', $datos);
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

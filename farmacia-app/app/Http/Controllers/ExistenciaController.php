<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExistenciaController extends Controller
{
    public function index(): View
    {
        $categories = DB::table('categorias')->leftJoin('productos', 'productos.categoria_id', '=', 'categorias.id')
            ->leftJoin('lotes', 'lotes.producto_id', '=', 'productos.id')->leftJoin('existencias', 'existencias.lote_id', '=', 'lotes.id')
            ->select('categorias.id', 'categorias.nombre')
            ->selectRaw("COALESCE(SUM(CASE WHEN productos.activo = 1 AND existencias.ubicacion = 'BODEGA' AND lotes.fecha_vencimiento >= ? THEN existencias.cantidad ELSE 0 END), 0) as bodega", [today()->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN productos.activo = 1 AND existencias.ubicacion = 'VITRINA' AND lotes.fecha_vencimiento >= ? THEN existencias.cantidad ELSE 0 END), 0) as vitrina", [today()->toDateString()])
            ->groupBy('categorias.id', 'categorias.nombre')->orderBy('categorias.nombre')->get();
        $products = DB::table('productos')->where('activo', true)->orderBy('nombre')->get();
        $sites = DB::table('establecimientos')->orderBy('nombre')->get();
        $stocks = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->join('establecimientos', 'establecimientos.id', '=', 'existencias.establecimiento_id')
            ->select('productos.nombre as producto', 'productos.forma_farmaceutica', 'productos.concentracion', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'establecimientos.nombre as establecimiento', 'existencias.lote_id', 'existencias.establecimiento_id', 'existencias.ubicacion', 'existencias.cantidad')
            ->where('lotes.fecha_vencimiento', '>=', today()->toDateString())
            ->orderBy('productos.nombre')->orderBy('lotes.fecha_vencimiento')->orderBy('lotes.id')->paginate(20);

        return view('catalogo.existencias', compact('categories', 'products', 'sites', 'stocks'));
    }

    public function site(Request $request): RedirectResponse
    {
        $data = $request->validate(['codigo' => ['required', 'string', 'max:50', Rule::unique('establecimientos', 'codigo')], 'nombre' => ['required', 'string', 'max:150']], ['required' => 'El campo :attribute es obligatorio.', 'codigo.unique' => 'Este código de establecimiento ya está registrado.'], ['codigo' => 'código']);
        DB::transaction(function () use ($data): void {
            $id = DB::table('establecimientos')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('site.created', details: ['site_id' => $id], entity: 'establecimientos', entityId: $id);
        });

        return redirect()->route('existencias.index')->with('status', 'Establecimiento registrado.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')],
            'establecimiento_id' => ['required', 'integer', Rule::exists('establecimientos', 'id')],
            'numero_lote' => ['required', 'string', 'max:100'], 'fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
            'ubicacion' => ['required', Rule::in(['BODEGA', 'VITRINA'])], 'cantidad' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'Selecciona un valor válido para :attribute.',
            'in' => 'Selecciona una ubicación válida.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'min.numeric' => 'La cantidad debe ser mayor que cero.',
            'date_format' => 'Ingresa una fecha válida.',
        ], ['producto_id' => 'producto', 'establecimiento_id' => 'establecimiento', 'numero_lote' => 'número de lote', 'fecha_vencimiento' => 'fecha de vencimiento', 'ubicacion' => 'ubicación']);
        DB::transaction(function () use ($data, $request): void {
            // El bloqueo evita registrar dos veces el mismo lote y ubicación a la vez.
            $product = DB::table('productos')->where('id', $data['producto_id'])->lockForUpdate()->first();
            if (! $product || ! $product->activo) {
                throw ValidationException::withMessages(['producto_id' => 'El producto está inactivo y no admite stock nuevo.']);
            }
            $lot = DB::table('lotes')->where('producto_id', $data['producto_id'])->where('numero_lote', $data['numero_lote'])->first();
            if ($lot && $lot->fecha_vencimiento !== $data['fecha_vencimiento']) {
                throw ValidationException::withMessages(['fecha_vencimiento' => 'El lote ya existe con otra fecha de vencimiento.']);
            }
            $lotId = $lot?->id ?? DB::table('lotes')->insertGetId(['producto_id' => $data['producto_id'], 'numero_lote' => $data['numero_lote'], 'fecha_vencimiento' => $data['fecha_vencimiento'], 'created_at' => now(), 'updated_at' => now()]);
            $key = ['lote_id' => $lotId, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => $data['ubicacion']];
            if (DB::table('existencias')->where($key)->exists()) {
                throw ValidationException::withMessages(['ubicacion' => 'Ya existe stock inicial para este lote y ubicación; no se puede registrar dos veces.']);
            }
            DB::table('existencias')->insert([...$key, 'cantidad' => $data['cantidad'], 'created_at' => now(), 'updated_at' => now()]);
            $movementId = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $request->user()->id, 'tipo' => 'registro_inicial', 'cantidad' => $data['cantidad'], 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('stock.initial_registered', details: ['lot_id' => $lotId, 'site_id' => $data['establecimiento_id'], 'location' => $data['ubicacion']], entity: 'movimientos_stock', entityId: $movementId);
        });

        return redirect()->route('existencias.index')->with('status', 'Stock inicial registrado.');
    }

    public function edit(int $lote, int $establecimiento, string $ubicacion): View
    {
        $stock = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'existencias.establecimiento_id')
            ->where('existencias.lote_id', $lote)->where('existencias.establecimiento_id', $establecimiento)->where('existencias.ubicacion', $ubicacion)
            ->select('existencias.*', 'productos.nombre as producto', 'productos.controlado', 'lotes.numero_lote', 'establecimientos.nombre as establecimiento')->first();
        abort_unless($stock, 404);

        $history = DB::table('movimientos_stock')
            ->leftJoin('users', 'users.id', '=', 'movimientos_stock.user_id')
            ->leftJoin('audit_events', function ($join): void {
                $join->on('audit_events.entidad_id', '=', 'movimientos_stock.id')
                    ->where('audit_events.entidad', '=', 'movimientos_stock')
                    ->where('audit_events.event_key', '=', 'stock.corrected');
            })
            ->where('movimientos_stock.lote_id', $lote)->where('movimientos_stock.establecimiento_id', $establecimiento)->where('movimientos_stock.ubicacion', $ubicacion)
            ->select('movimientos_stock.tipo', 'movimientos_stock.cantidad', 'movimientos_stock.created_at', 'users.name as usuario', 'audit_events.details')
            ->orderByDesc('movimientos_stock.id')->limit(20)->get();

        return view('catalogo.corregir-existencia', compact('stock', 'history'));
    }

    public function correct(Request $request, int $lote, int $establecimiento, string $ubicacion): RedirectResponse
    {
        $data = $request->validate([
            'cantidad_anterior' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'cantidad' => ['required', 'integer', 'regex:/\A(?:0|[1-9][0-9]*)\z/', 'min:0', 'max:4294967295'],
            'motivo' => ['required', 'string', 'max:255'],
            'es_perdida' => ['nullable', 'boolean'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'cantidad.regex' => 'Ingresa un número entero sin ceros al inicio.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'min.numeric' => 'La cantidad no puede ser negativa.',
        ], ['cantidad_anterior' => 'cantidad anterior']);

        DB::transaction(function () use ($data, $request, $lote, $establecimiento, $ubicacion): void {
            $productId = DB::table('lotes')->where('id', $lote)->value('producto_id');
            abort_if($productId === null, 404);
            $product = DB::table('productos')->where('id', $productId)->lockForUpdate()->first();
            abort_unless($product, 404);
            if ($product->controlado) {
                throw ValidationException::withMessages(['cantidad' => 'La corrección de medicamentos controlados requiere el flujo de autorización, que aún no está disponible.']);
            }
            $key = ['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => $ubicacion];
            $stock = DB::table('existencias')->where($key)->lockForUpdate()->first();
            abort_unless($stock, 404);
            $previous = (int) $stock->cantidad;
            $corrected = (int) $data['cantidad'];
            $motivo = trim($data['motivo']);
            $perdida = (bool) ($data['es_perdida'] ?? false);
            if ($motivo === '') {
                throw ValidationException::withMessages(['motivo' => 'Ingresa una justificación.']);
            }
            if ($previous !== (int) $data['cantidad_anterior']) {
                throw ValidationException::withMessages(['cantidad' => 'El stock cambió desde que abriste el formulario. Vuelve a abrirlo y revisa la cantidad actual.']);
            }
            if ($previous === $corrected) {
                throw ValidationException::withMessages(['cantidad' => 'La cantidad corregida debe ser distinta de la cantidad actual.']);
            }
            if ($perdida && $corrected >= $previous) {
                throw ValidationException::withMessages(['es_perdida' => 'Solo una disminución de stock puede registrarse como pérdida.']);
            }
            DB::table('existencias')->where($key)->update(['cantidad' => $corrected, 'updated_at' => now()]);
            $tipo = $perdida ? 'perdida_salida' : ($corrected > $previous ? 'correccion_entrada' : 'correccion_salida');
            $movementId = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $request->user()->id, 'tipo' => $tipo, 'cantidad' => abs($corrected - $previous), 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('stock.corrected', details: ['cantidad_anterior' => $previous, 'cantidad_corregida' => $corrected, 'motivo' => $motivo, 'clasificacion' => $perdida ? 'perdida' : 'correccion'], entity: 'movimientos_stock', entityId: $movementId);
        });

        return redirect()->route('existencias.index')->with('status', 'Stock corregido y movimiento registrado.');
    }
}

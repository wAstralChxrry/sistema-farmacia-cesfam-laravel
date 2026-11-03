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
            ->selectRaw("COALESCE(SUM(CASE WHEN existencias.ubicacion = 'BODEGA' THEN existencias.cantidad ELSE 0 END), 0) as bodega")
            ->selectRaw("COALESCE(SUM(CASE WHEN existencias.ubicacion = 'VITRINA' THEN existencias.cantidad ELSE 0 END), 0) as vitrina")
            ->groupBy('categorias.id', 'categorias.nombre')->orderBy('categorias.nombre')->get();
        $products = DB::table('productos')->orderBy('nombre')->get();
        $sites = DB::table('establecimientos')->orderBy('nombre')->get();
        $stocks = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->join('establecimientos', 'establecimientos.id', '=', 'existencias.establecimiento_id')
            ->select('productos.nombre as producto', 'productos.forma_farmaceutica', 'productos.concentracion', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'establecimientos.nombre as establecimiento', 'existencias.ubicacion', 'existencias.cantidad')
            ->orderBy('productos.nombre')->paginate(20);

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
            // Serialize initial registration for the same product across requests.
            DB::table('productos')->where('id', $data['producto_id'])->lockForUpdate()->first();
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
}

<?php

namespace App\Http\Controllers;

use App\Services\AlertaService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlertaController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['estado' => ['nullable', 'in:activas,historial'], 'establecimiento_id' => ['nullable', 'integer', 'exists:establecimientos,id'], 'tipo' => ['nullable', 'in:STOCK,VENCIMIENTO,CARRO_STOCK,CARRO_VENCIMIENTO'], 'producto_id' => ['nullable', 'integer', 'exists:productos,id']]);
        $history = ($filters['estado'] ?? 'activas') === 'historial';
        $query = DB::table('alertas')->leftJoin('establecimientos', 'establecimientos.id', '=', 'alertas.establecimiento_id')
            ->leftJoin('productos', 'productos.id', '=', 'alertas.producto_id')->leftJoin('insumos_carro_paro as insumos', 'insumos.id', '=', 'alertas.insumo_id')->leftJoin('users', 'users.id', '=', 'alertas.resuelta_por')
            ->select('alertas.*', 'establecimientos.nombre as establecimiento', 'productos.nombre as producto', 'insumos.nombre as insumo', 'insumos.tipo_carro', 'users.name as responsable')
            ->whereIn('alertas.tipo', ['STOCK', 'VENCIMIENTO', 'CARRO_STOCK', 'CARRO_VENCIMIENTO'])
            ->whereIn('alertas.estado', $history ? ['RESUELTA', 'SUPERADA'] : ['ACTIVA'])
            ->when(! empty($filters['establecimiento_id']), fn ($q) => $q->where('alertas.establecimiento_id', $filters['establecimiento_id']))
            ->when(! empty($filters['tipo']), fn ($q) => $q->where('alertas.tipo', $filters['tipo']))
            ->when(! empty($filters['producto_id']), fn ($q) => $q->where('alertas.producto_id', $filters['producto_id']))
            ->orderByDesc('alertas.fecha_generacion')->orderByDesc('alertas.id');
        $alerts = $query->paginate(20)->withQueryString();
        $sites = DB::table('establecimientos')->orderBy('nombre')->get();
        $products = DB::table('productos')->orderBy('nombre')->get(['id', 'nombre']);

        return view('alertas.index', compact('alerts', 'sites', 'products', 'filters', 'history'));
    }

    public function revisar(AlertaService $service): RedirectResponse
    {
        $service->revisar();

        return back()->with('status', 'La revisión de inventario terminó.');
    }

    public function resolver(int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $alert = DB::table('alertas')->where('id', $id)->lockForUpdate()->first();
            abort_unless($alert && $alert->estado === 'ACTIVA', 404);
            DB::table('alertas')->where('id', $id)->update(['estado' => 'RESUELTA', 'resuelta_por' => auth()->id(), 'fecha_resolucion' => now()]);
            app(AuditLogger::class)->record('alert.resolved', details: ['alert_id' => $id], entity: 'alertas', entityId: $id);
        });

        return back()->with('status', 'Alerta marcada como resuelta y guardada en el historial.');
    }

    public function configurar(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['dias_alerta_vencimiento' => ['required', 'integer', 'min:0', 'max:365']]);
        DB::transaction(function () use ($id, $data): void {
            abort_unless(DB::table('establecimientos')->where('id', $id)->lockForUpdate()->first(), 404);
            DB::table('establecimientos')->where('id', $id)->update($data);
            app(AuditLogger::class)->record('alert.settings_updated', details: $data, entity: 'establecimientos', entityId: $id);
        });

        return back()->with('status', 'Plazo de vencimiento actualizado. Ejecuta una revisión para aplicar el cambio.');
    }
}

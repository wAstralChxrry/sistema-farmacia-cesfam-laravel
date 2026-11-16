<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'evento' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), ['after_or_equal:desde'])],
        ]);

        $eventos = AuditEvent::query()
            ->with('actor:id,name')
            ->when($filtros['evento'] ?? null, fn ($query, $evento) => $query->where('event_key', $evento))
            ->when($filtros['desde'] ?? null, fn ($query, $fecha) => $query->where('created_at', '>=', $fecha.' 00:00:00'))
            ->when($filtros['hasta'] ?? null, function ($query, $fecha): void {
                if ($fecha === '9999-12-31') {
                    $query->whereNotNull('created_at');
                } else {
                    $query->where('created_at', '<', CarbonImmutable::parse($fecha)->addDay()->startOfDay()->toDateTimeString());
                }
            })
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        $tipos = AuditEvent::query()->select('event_key')->distinct()->orderBy('event_key')->pluck('event_key');

        return view('auditoria.index', compact('eventos', 'filtros', 'tipos'));
    }
}

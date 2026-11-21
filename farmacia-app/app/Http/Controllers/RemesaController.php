<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRemesaRequest;
use App\Services\RecepcionRemesaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RemesaController extends Controller
{
    public function index(): View
    {
        $remesas = DB::table('remesas')->join('establecimientos', 'establecimientos.id', '=', 'remesas.establecimiento_id')
            ->join('users', 'users.id', '=', 'remesas.usuario_id')
            ->select('remesas.*', 'establecimientos.nombre as establecimiento', 'users.name as usuario')
            ->orderByDesc('remesas.id')->paginate(20);

        return view('remesas.index', compact('remesas'));
    }

    public function create(): View
    {
        $productos = DB::table('productos')->where('activo', true)->orderBy('nombre')->get();
        $establecimientos = DB::table('establecimientos')->orderBy('nombre')->get();

        return view('remesas.create', compact('productos', 'establecimientos'));
    }

    public function store(StoreRemesaRequest $request, RecepcionRemesaService $service): RedirectResponse
    {
        try {
            $service->confirmar($request->validated(), $request->user());
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23000' && DB::table('remesas')->where('guia_despacho', $request->validated('guia_despacho'))->exists()) {
                throw ValidationException::withMessages(['guia_despacho' => 'Esta guía de despacho ya fue registrada.']);
            }
            throw $exception;
        }

        return redirect()->route('remesas.index')->with('status', 'Remesa recibida y stock actualizado.');
    }

    public function show(int $id): View
    {
        $remesa = DB::table('remesas')->join('establecimientos', 'establecimientos.id', '=', 'remesas.establecimiento_id')
            ->join('users', 'users.id', '=', 'remesas.usuario_id')->where('remesas.id', $id)
            ->select('remesas.*', 'establecimientos.nombre as establecimiento', 'users.name as usuario')->first();
        abort_unless($remesa, 404);
        $detalles = DB::table('remesa_detalle')->join('lotes', 'lotes.id', '=', 'remesa_detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('remesa_id', $id)
            ->select('remesa_detalle.*', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'productos.nombre as producto')
            ->orderBy('remesa_detalle.id')->get();

        return view('remesas.show', compact('remesa', 'detalles'));
    }
}

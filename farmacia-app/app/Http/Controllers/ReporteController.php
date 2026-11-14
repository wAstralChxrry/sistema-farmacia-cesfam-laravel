<?php

namespace App\Http\Controllers;

use App\Services\ExportacionExcelService;
use App\Services\HistorialReportesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function index(Request $request, HistorialReportesService $reportes): View
    {
        $filtros = $this->validar($request);
        $movimientos = $reportes->consultar($filtros)->paginate(25)->withQueryString();
        $productos = DB::table('productos')->select('id', 'nombre', 'concentracion')->orderBy('nombre')->get();
        $usuarios = DB::table('users')->select('id', 'name')->orderBy('name')->get();

        return view('reportes.index', compact('filtros', 'movimientos', 'productos', 'usuarios'));
    }

    public function pdf(Request $request, HistorialReportesService $reportes): Response
    {
        $filtros = $this->validar($request);
        $movimientos = $reportes->consultar($filtros)->limit(1001)->get();
        if ($movimientos->count() > 1000) {
            throw ValidationException::withMessages(['exportacion' => 'El reporte supera 1.000 filas. Acota las fechas u otros filtros para exportarlo.']);
        }
        $productoFiltro = isset($filtros['producto']) ? DB::table('productos')->where('id', $filtros['producto'])->value('nombre') : null;
        $usuarioFiltro = isset($filtros['usuario']) ? DB::table('users')->where('id', $filtros['usuario'])->value('name') : null;

        return Pdf::loadView('reportes.pdf', compact('filtros', 'movimientos', 'productoFiltro', 'usuarioFiltro'))
            ->setPaper('a4', 'landscape')->download('reporte-farmacia.pdf');
    }

    public function excel(Request $request, HistorialReportesService $reportes, ExportacionExcelService $excel): StreamedResponse
    {
        $filtros = $this->validar($request);
        $movimientos = $reportes->consultar($filtros)->limit(1001)->get();
        if ($movimientos->count() > 1000) {
            throw ValidationException::withMessages(['exportacion' => 'El reporte supera 1.000 filas. Acota las fechas u otros filtros para exportarlo.']);
        }
        $producto = isset($filtros['producto']) ? DB::table('productos')->where('id', $filtros['producto'])->value('nombre') : null;
        $usuario = isset($filtros['usuario']) ? DB::table('users')->where('id', $filtros['usuario'])->value('name') : null;
        $archivo = $excel->crear($movimientos, $filtros, $producto, $usuario);

        return response()->streamDownload(function () use ($archivo): void {
            try {
                (new Xlsx($archivo))->save('php://output');
            } finally {
                $archivo->disconnectWorksheets();
            }
        }, 'reporte-farmacia.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), ['after_or_equal:desde'])],
            'producto' => ['nullable', 'integer', Rule::exists('productos', 'id')],
            'usuario' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'tipo' => ['nullable', Rule::in(['entrega', 'remesa', 'pedido'])],
        ]);
    }
}

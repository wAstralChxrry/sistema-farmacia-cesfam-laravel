<?php

namespace App\Http\Controllers;

use App\Services\ExportacionExcelService;
use App\Services\HistorialReportesService;
use App\Services\KardexService;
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
    public function kardex(Request $request, KardexService $kardex): View
    {
        $filtros = $this->validarKardex($request);
        $historico = ($filtros['vista'] ?? 'movimientos') === 'historico';
        $descuadres = $historico && $kardex->hayDescuadresActuales();
        $filtros['corte'] = $filtros['corte'] ?? today()->toDateString();
        $resultados = ($historico ? $kardex->historico($filtros) : $kardex->movimientos($filtros))->paginate(25)->withQueryString();
        $productos = DB::table('productos')->select('id', 'nombre', 'concentracion')->orderBy('nombre')->get();
        $establecimientos = DB::table('establecimientos')->select('id', 'nombre')->orderBy('nombre')->get();
        $usuarios = DB::table('users')->select('id', 'name')->orderBy('name')->get();

        return view('reportes.kardex', compact('filtros', 'historico', 'descuadres', 'resultados', 'productos', 'establecimientos', 'usuarios'));
    }

    public function exportarKardex(Request $request, KardexService $kardex): StreamedResponse
    {
        $filtros = $this->validarKardex($request);
        $filtros['corte'] = $filtros['corte'] ?? today()->toDateString();
        $historico = ($filtros['vista'] ?? 'movimientos') === 'historico';
        $descuadres = $historico && $kardex->hayDescuadresActuales();
        $rows = $historico ? $kardex->historico($filtros) : $kardex->movimientos($filtros);

        return response()->streamDownload(function () use ($rows, $historico, $filtros, $descuadres): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $historico
                ? ['Fecha de corte', 'Producto', 'Concentración', 'Lote', 'Vencimiento', 'Establecimiento', 'Ubicación', 'Saldo según movimientos', 'Movimientos desconocidos', 'Conciliación actual global']
                : ['Fecha', 'Tipo', 'Producto', 'Concentración', 'Lote', 'Vencimiento', 'Establecimiento', 'Ubicación', 'Cantidad', 'Usuario', 'Referencia tipo', 'Referencia ID', 'Justificación'], ',', '"', '');
            $hayFilas = false;
            foreach ($rows->cursor() as $row) {
                $hayFilas = true;
                $detalle = $historico ? [] : json_decode($row->correccion_detalle ?? '{}', true);
                $detalle = is_array($detalle) ? $detalle : [];
                $fields = $historico
                    ? [$filtros['corte'], $row->producto, $row->concentracion, $row->numero_lote, $row->fecha_vencimiento, $row->establecimiento, $row->ubicacion, $row->saldo, $row->desconocidos, $descuadres ? 'Hay diferencias; revisar historial' : 'Sin diferencias detectadas; no acredita integridad histórica']
                    : [$row->created_at, $row->tipo, $row->producto, $row->concentracion, $row->numero_lote, $row->fecha_vencimiento, $row->establecimiento, $row->ubicacion, $row->cantidad, $row->usuario, $row->referencia_tipo, $row->referencia_id, $detalle['motivo'] ?? null];
                fputcsv($file, array_map(fn ($value) => is_string($value) && preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'".$value : $value, $fields), ',', '"', '');
            }
            if ($historico && $descuadres && ! $hayFilas) {
                fputcsv($file, [$filtros['corte'], 'Sin registros para los filtros', '', '', '', '', '', '', '', 'Hay diferencias; revisar historial'], ',', '"', '');
            }
            fclose($file);
        }, $historico ? 'inventario-historico.csv' : 'kardex.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validarKardex(Request $request): array
    {
        return $request->validate([
            'vista' => ['nullable', Rule::in(['movimientos', 'historico'])],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), ['after_or_equal:desde'])],
            'corte' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'producto' => ['nullable', 'integer', Rule::exists('productos', 'id')],
            'establecimiento' => ['nullable', 'integer', Rule::exists('establecimientos', 'id')],
            'usuario' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'lote' => ['nullable', 'string', 'max:100'],
            'sentido' => ['nullable', Rule::in(['entrada', 'salida', 'perdida'])],
        ]);
    }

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
            throw ValidationException::withMessages(['exportacion' => 'El PDF admite hasta 1.000 filas. Acota los filtros o utiliza Excel.']);
        }
        $productoFiltro = isset($filtros['producto']) ? DB::table('productos')->where('id', $filtros['producto'])->value('nombre') : null;
        $usuarioFiltro = isset($filtros['usuario']) ? DB::table('users')->where('id', $filtros['usuario'])->value('name') : null;

        return Pdf::loadView('reportes.pdf', compact('filtros', 'movimientos', 'productoFiltro', 'usuarioFiltro'))
            ->setPaper('a4', 'landscape')->download('reporte-farmacia.pdf');
    }

    public function excel(Request $request, HistorialReportesService $reportes, ExportacionExcelService $excel): StreamedResponse
    {
        $filtros = $this->validar($request);
        $movimientos = $reportes->consultar($filtros)->get();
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

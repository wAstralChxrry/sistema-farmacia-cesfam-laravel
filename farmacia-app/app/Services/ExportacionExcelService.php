<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ExportacionExcelService
{
    public function crear(Collection $movimientos, array $filtros, ?string $producto, ?string $usuario): Spreadsheet
    {
        $archivo = new Spreadsheet;
        $hoja = $archivo->getActiveSheet();
        $hoja->setTitle('Historial');
        $encabezados = [
            ['Historial de farmacia'],
            ['Desde', $filtros['desde'] ?? 'Sin límite', 'Hasta', $filtros['hasta'] ?? 'Sin límite', 'Registros', (string) $movimientos->count()],
            ['Tipo', match ($filtros['tipo'] ?? null) {
                'entrega' => 'Entregas', 'remesa' => 'Remesas recibidas', 'pedido' => 'Pedidos', default => 'Todos'
            }, 'Producto', $producto ?? 'Todos', 'Usuario', $usuario ?? 'Todos', 'Generado', now()->format('d-m-Y H:i')],
            ['Las solicitudes pendientes de autorización aún no son entregas confirmadas.'],
            ['Fecha', 'Tipo', 'Referencia', 'Producto', 'Concentración', 'Lote', 'Cantidad', 'Establecimiento', 'Usuario', 'Estado'],
        ];
        foreach ($encabezados as $indice => $fila) {
            foreach ($fila as $columna => $valor) {
                $hoja->setCellValueExplicit(chr(65 + $columna).($indice + 1), (string) $valor, DataType::TYPE_STRING);
            }
        }
        foreach ($movimientos as $indice => $movimiento) {
            $fila = $indice + 6;
            $valores = [
                Date::PHPToExcel(Carbon::parse($movimiento->fecha)), ucfirst($movimiento->tipo),
                (string) $movimiento->referencia, $movimiento->producto, $movimiento->concentracion ?? '',
                $movimiento->lote ?? '', (int) $movimiento->cantidad, $movimiento->establecimiento ?? 'No registrado',
                $movimiento->usuario, match ($movimiento->estado) {
                    'PENDIENTE_AUTORIZACION' => 'Pendiente de autorización',
                    default => str_replace('_', ' ', ucfirst(mb_strtolower($movimiento->estado))),
                },
            ];
            foreach ($valores as $columna => $valor) {
                $hoja->setCellValueExplicit(chr(65 + $columna).$fila, $valor, in_array($columna, [0, 6], true) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
        $ultimaFila = max(6, $movimientos->count() + 5);
        $hoja->setShowGridlines(false);
        $archivo->getDefaultStyle()->getFont()->setName('Arial')->setSize(10)->getColor()->setRGB('0F172A');
        $hoja->getStyle('A1:J'.$ultimaFila)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('0F6CBD');
        $hoja->getRowDimension(1)->setRowHeight(28);
        $hoja->getStyle('A2:J3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        foreach (['A2', 'C2', 'E2', 'A3', 'C3', 'E3', 'G3'] as $celda) {
            $hoja->getStyle($celda)->getFont()->setBold(true)->getColor()->setRGB('475569');
        }
        foreach (['B2', 'D2', 'F2', 'B3', 'D3', 'F3', 'H3'] as $celda) {
            $hoja->getStyle($celda)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }
        $hoja->getRowDimension(2)->setRowHeight(23);
        $hoja->getRowDimension(3)->setRowHeight(28);
        $hoja->getStyle('A2:J3')->getAlignment()->setWrapText(true);
        $hoja->mergeCells('A4:J4');
        $hoja->getStyle('A4:J4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFBEB');
        $hoja->getStyle('A4')->getFont()->getColor()->setRGB('78350F');
        $hoja->getStyle('A4')->getAlignment()->setWrapText(true);
        $hoja->getRowDimension(4)->setRowHeight(27);
        $hoja->getStyle('A5:J5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F6CBD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $hoja->getRowDimension(5)->setRowHeight(25);
        foreach ($movimientos as $indice => $movimiento) {
            $fila = $indice + 6;
            if ($indice % 2 === 1) {
                $hoja->getStyle('A'.$fila.':J'.$fila)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }
            $hoja->getRowDimension($fila)->setRowHeight(-1);
        }
        $hoja->getStyle('A6:A'.$ultimaFila)->getNumberFormat()->setFormatCode('dd-mm-yyyy');
        $hoja->getStyle('G6:G'.$ultimaFila)->getNumberFormat()->setFormatCode('#,##0');
        $hoja->getStyle('A6:J'.$ultimaFila)->getAlignment()->setWrapText(true);
        $hoja->getStyle('A6:A'.$ultimaFila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $hoja->getStyle('G6:G'.$ultimaFila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (['B', 'C', 'D', 'E', 'F', 'H', 'I', 'J'] as $columna) {
            $hoja->getStyle($columna.'6:'.$columna.$ultimaFila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        }
        $hoja->freezePane('A6');
        $hoja->setAutoFilter('A5:J'.max(5, $movimientos->count() + 5));
        foreach (['A' => 15, 'B' => 20, 'C' => 24, 'D' => 28, 'E' => 19, 'F' => 20, 'G' => 14, 'H' => 25, 'I' => 25, 'J' => 25] as $columna => $ancho) {
            $hoja->getColumnDimension($columna)->setWidth($ancho);
        }

        return $archivo;
    }
}

<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Historial de farmacia</title><style>body{font-family:DejaVu Sans,sans-serif;color:#172033;font-size:9px}h1{font-size:18px}p{margin:4px 0}table{width:100%;border-collapse:collapse;margin-top:14px}th,td{border:1px solid #aab3bf;padding:5px;text-align:left}th{background:#eaf2fa}thead{display:table-header-group}tr{page-break-inside:avoid}</style></head><body>
<h1>Historial de farmacia</h1>
<p>Generado: {{ now()->format('d-m-Y H:i') }} · {{ $movimientos->count() }} registros</p>
<p>Desde: {{ $filtros['desde'] ?? 'Sin límite' }} · Hasta: {{ $filtros['hasta'] ?? 'Sin límite' }} · Tipo: {{ $filtros['tipo'] ?? 'Todos' }}</p>
<p>Producto: {{ $productoFiltro ?? 'Todos' }} · Usuario: {{ $usuarioFiltro ?? 'Todos' }}</p>
<p>Las solicitudes pendientes de autorización aún no son entregas confirmadas.</p>
<table><thead><tr><th>Fecha</th><th>Tipo y referencia</th><th>Producto</th><th>Lote</th><th>Cantidad</th><th>Establecimiento</th><th>Usuario</th><th>Estado</th></tr></thead><tbody>
@forelse ($movimientos as $movimiento)
<tr><td>{{ \Carbon\Carbon::parse($movimiento->fecha)->format('d-m-Y') }}</td><td>{{ ucfirst($movimiento->tipo) }} #{{ $movimiento->referencia }}</td><td>{{ $movimiento->producto }} {{ $movimiento->concentracion }}</td><td>{{ $movimiento->lote ?? '—' }}</td><td>{{ $movimiento->cantidad }}</td><td>{{ $movimiento->establecimiento ?? 'No registrado' }}</td><td>{{ $movimiento->usuario }}</td><td>{{ str_replace('_', ' ', ucfirst(mb_strtolower($movimiento->estado))) }}</td></tr>
@empty
<tr><td colspan="8">No hay registros con estos filtros.</td></tr>
@endforelse
</tbody></table></body></html>

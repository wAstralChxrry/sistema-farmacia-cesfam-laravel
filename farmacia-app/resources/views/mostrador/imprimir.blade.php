<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante simulado {{ $boleta }}</title>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        body { font-family: sans-serif; color: #0f172a; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        table { border-collapse: collapse; width: 100%; } th, td { border-bottom: 1px solid #cbd5e1; text-align: left; padding: .5rem; }
        button { padding: .8rem 1.2rem; font-weight: bold; cursor: pointer; }
        @media print { .acciones { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <h1>Comprobante simulado</h1>
    <p>Documento de simulación; no es una boleta electrónica tributaria.</p>
    <p>Folio: {{ $boleta }}<br>Fecha: {{ $dispensacion->fecha_hora }}<br>Paciente: {{ $dispensacion->paciente }}<br>RUT: {{ $dispensacion->rut }}<br>Receta: {{ $dispensacion->receta }}</p>
    <table>
        <thead><tr><th>Producto</th><th>Lote</th><th>Cantidad</th><th>Valor unitario</th></tr></thead>
        <tbody>@foreach ($detalles as $detalle)<tr><td>{{ $detalle->producto }}</td><td>{{ $detalle->numero_lote }}</td><td>{{ $detalle->cantidad }}</td><td>${{ number_format((float) $detalle->valor_unitario, 0, ',', '.') }}</td></tr>@endforeach</tbody>
    </table>
    <p><strong>Total: ${{ number_format((float) $dispensacion->total, 0, ',', '.') }}</strong></p>
    <div class="acciones"><button type="button" id="imprimir">Imprimir comprobante</button></div>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">document.getElementById('imprimir').addEventListener('click', () => window.print()); window.addEventListener('load', () => window.print());</script>
</body>
</html>

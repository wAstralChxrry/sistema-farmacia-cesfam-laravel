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
        .copia + .copia { border-top: 2px dashed #94a3b8; margin-top: 2rem; padding-top: 1rem; }
        @media print { .acciones { display: none; } body { margin: 0; } .copia + .copia { border: 0; margin: 0; padding: 0; break-before: page; page-break-before: always; } }
    </style>
</head>
<body>
    @foreach (['Copia para el cliente', 'Copia para atención'] as $destino)
        <section class="copia" aria-label="{{ $destino }}">
            <h1>Comprobante simulado</h1>
            <h2>{{ $destino }}</h2>
            <p>Documento de simulación; no es una boleta electrónica tributaria.</p>
            <p>Folio: {{ $boleta }}<br>Fecha: {{ $dispensacion->fecha_hora }}<br>Paciente: {{ $dispensacion->paciente }}<br>RUT: {{ $dispensacion->rut }}<br>Receta: {{ $dispensacion->receta }}</p>
            <table>
                <thead><tr><th>Producto</th><th>Lote</th><th>Cantidad</th></tr></thead>
                <tbody>@foreach ($detalles as $detalle)<tr><td>{{ $detalle->producto }}</td><td>{{ $detalle->numero_lote }}</td><td>{{ $detalle->cantidad }}</td></tr>@endforeach</tbody>
            </table>
        </section>
    @endforeach
    <div class="acciones"><button type="button" id="imprimir">Imprimir comprobante</button></div>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">document.getElementById('imprimir').addEventListener('click', () => window.print()); window.addEventListener('load', () => window.print());</script>
</body>
</html>

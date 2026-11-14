@if ($alertasLibro->isNotEmpty())
    <section aria-labelledby="alertas-libro" class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5">
        <h2 id="alertas-libro" class="font-semibold text-amber-950">Alertas registradas pendientes de revisión</h2>
        <p class="mt-1 text-sm text-amber-950">Se muestran las últimas 20 alertas activas. Una recepción posterior puede explicar una diferencia; revisa los movimientos.</p>
        <ul class="mt-3 space-y-1 text-sm text-amber-950">
            @foreach ($alertasLibro as $alerta)
                <li>{{ $alerta->fecha_generacion }} · {{ $alerta->producto }}: {{ $alerta->mensaje }}</li>
            @endforeach
        </ul>
    </section>
@endif

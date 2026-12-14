@php($dinero = fn ($v) => \App\Services\GeneradorPdf::dinero($v))
@php($clientes = \App\Models\Cliente::pluck('nombre', 'id'))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de facturas</title>
    @include('pdf.estilos')
</head>
<body>
    @include('pdf.cabecera')

    <footer>{{ $empresa['nombre'] }} · Reporte de facturas · Generado el {{ now()->format('d/m/Y H:i') }}</footer>

    <h1>Reporte de facturas</h1>
    <p class="muted">
        {{ $facturas->count() }} facturas
        @if (!empty($filtros['estado'])) · Estado: {{ \App\Models\Factura::ESTADOS[$filtros['estado']] }} @endif
        @if (!empty($filtros['cliente_id'])) · Cliente: {{ $clientes[$filtros['cliente_id']] ?? '—' }} @endif
        @if (!empty($filtros['desde'])) · Desde {{ \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') }} @endif
        @if (!empty($filtros['hasta'])) · Hasta {{ \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') }} @endif
        @if (!empty($filtros['buscar'])) · Búsqueda: «{{ $filtros['buscar'] }}» @endif
    </p>

    <table class="detalle">
        <thead>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Vencimiento</th>
                <th>Cliente</th>
                <th>NIF/CIF</th>
                <th>Estado</th>
                <th class="num">Subtotal</th>
                <th class="num">IVA</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($facturas as $factura)
                <tr>
                    <td>{{ $factura->numero }}</td>
                    <td>{{ $factura->fecha->format('d/m/Y') }}</td>
                    <td>{{ $factura->vencimiento?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $factura->cliente->nombre }}</td>
                    <td>{{ $factura->cliente->documento }}</td>
                    <td><span class="estado estado-{{ $factura->estado }}">{{ $factura->estadoTexto() }}</span></td>
                    <td class="num">{{ $dinero($factura->subtotal()) }}</td>
                    <td class="num">{{ $dinero($factura->impuesto()) }}</td>
                    <td class="num">{{ $dinero($factura->total()) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center">No hay facturas con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>

    @php($validas = $facturas->where('estado', '!=', 'anulada'))
    <table class="totales" style="width:45%; margin:14px 0 0 auto; page-break-inside: avoid">
        @foreach (\App\Models\Factura::ESTADOS as $valor => $texto)
            <tr>
                <td>{{ $texto }} ({{ $facturas->where('estado', $valor)->count() }})</td>
                <td class="num">{{ $dinero($facturas->where('estado', $valor)->sum(fn ($f) => $f->total())) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td>TOTAL FACTURADO (sin anuladas)</td><td class="num">{{ $dinero($validas->sum(fn ($f) => $f->total())) }}</td></tr>
    </table>
</body>
</html>

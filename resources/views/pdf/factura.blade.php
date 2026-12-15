@php($dinero = fn ($v) => \App\Services\GeneradorPdf::dinero($v))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->numero }}</title>
    @include('pdf.estilos')
    @isset($vistaPrevia)
        {{-- Solo en la vista HTML: simula el tamaño A4 en pantalla. --}}
        <style>body { width: 714px; margin: 125px auto; } header, footer { position: static; }</style>
    @endisset
</head>
<body>
    @include('pdf.cabecera')

    <footer>
        {{ $empresa['nombre'] }} · Factura {{ $factura->numero }} · Generado el {{ now()->format('d/m/Y H:i') }}
    </footer>

    @if (in_array($factura->estado, ['pagada', 'anulada']))
        <div class="sello">{{ mb_strtoupper($factura->estadoTexto()) }}</div>
    @endif

    <main>
        <table>
            <tr>
                <td style="width:55%; vertical-align:top">
                    <h1>FACTURA</h1>
                    <div><strong>N.º {{ $factura->numero }}</strong></div>
                    <div class="muted">Fecha: {{ $factura->fecha->format('d/m/Y') }}</div>
                    @if ($factura->vencimiento)
                        <div class="muted">Vencimiento: {{ $factura->vencimiento->format('d/m/Y') }}</div>
                    @endif
                    <div style="margin-top:6px">
                        <span class="estado estado-{{ $factura->estado }}">{{ $factura->estadoTexto() }}</span>
                    </div>
                </td>
                <td style="width:45%; vertical-align:top">
                    <div class="caja">
                        <div class="etiqueta">Facturar a</div>
                        <strong>{{ $factura->cliente->nombre }}</strong><br>
                        @if ($factura->cliente->documento) NIF/CIF: {{ $factura->cliente->documento }}<br> @endif
                        @if ($factura->cliente->direccion) {{ $factura->cliente->direccion }}<br> @endif
                        @if ($factura->cliente->ciudad) {{ $factura->cliente->ciudad }}<br> @endif
                        @if ($factura->cliente->email) {{ $factura->cliente->email }} @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- DomPDF repite el <thead> en cada página cuando la tabla no cabe en una sola. --}}
        <table class="detalle" style="margin-top:18px">
            <thead>
                <tr>
                    <th style="width:5%">#</th>
                    <th>Concepto</th>
                    <th class="num" style="width:10%">Cantidad</th>
                    <th class="num" style="width:15%">Precio</th>
                    <th class="num" style="width:8%">IVA</th>
                    <th class="num" style="width:16%">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($factura->lineas as $linea)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $linea->descripcion }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $linea->cantidad, 2, ',', '.'), '0'), ',') }}</td>
                        <td class="num">{{ $dinero((float) $linea->precio) }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $linea->iva, 2, ',', ''), '0'), ',') }} %</td>
                        <td class="num">{{ $dinero($linea->importe()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table style="margin-top:12px; page-break-inside: avoid">
            <tr>
                <td style="width:55%; vertical-align:top; padding-right:20px">
                    @if ($factura->notas)
                        <div class="etiqueta">Notas</div>
                        <p style="margin-top:2px">{{ $factura->notas }}</p>
                    @endif
                    <div class="etiqueta">Forma de pago</div>
                    <p style="margin-top:2px">Transferencia bancaria a ES00 0000 0000 0000 0000 0000 indicando el número de factura.</p>
                </td>
                <td style="width:45%; vertical-align:top">
                    <table class="totales">
                        <tr><td>Base imponible</td><td class="num">{{ $dinero($factura->subtotal()) }}</td></tr>
                        @foreach ($factura->desgloseIva() as $tipo => $iva)
                            <tr><td>IVA {{ str_replace('.', ',', $tipo) }} % <span class="muted">s/ {{ $dinero($iva['base']) }}</span></td><td class="num">{{ $dinero($iva['cuota']) }}</td></tr>
                        @endforeach
                        <tr class="total"><td>TOTAL</td><td class="num">{{ $dinero($factura->total()) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </main>
</body>
</html>

<header>
    <table class="cabecera">
        <tr>
            <td>
                @if ($logo)
                    {{-- data:image/...;base64: DomPDF no necesita leer ninguna ruta ni URL remota --}}
                    <img src="{{ $logo }}" class="logo" alt="Logo">
                @else
                    <strong style="font-size:16px;color:#b02a37">{{ $empresa['nombre'] }}</strong>
                @endif
            </td>
            <td class="empresa">
                <strong>{{ $empresa['nombre'] }}</strong><br>
                NIF {{ $empresa['documento'] }} · {{ $empresa['direccion'] }}<br>
                {{ $empresa['telefono'] }} · {{ $empresa['email'] }} · {{ $empresa['web'] }}
                @isset($factura)
                    <div class="doc">Factura <strong>{{ $factura->numero }}</strong> · {{ $factura->fecha->format('d/m/Y') }}</div>
                @endisset
            </td>
        </tr>
    </table>
</header>

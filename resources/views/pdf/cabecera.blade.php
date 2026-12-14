<header>
    <table class="cabecera">
        <tr>
            <td>
                @if ($logo)
                    <img src="{{ $logo }}" class="logo" alt="Logo">
                @else
                    <strong style="font-size:16px;color:#b02a37">{{ $empresa['nombre'] }}</strong>
                @endif
            </td>
            <td class="empresa">
                <strong>{{ $empresa['nombre'] }}</strong><br>
                NIF {{ $empresa['documento'] }} · {{ $empresa['direccion'] }}<br>
                {{ $empresa['telefono'] }} · {{ $empresa['email'] }} · {{ $empresa['web'] }}
            </td>
        </tr>
    </table>
</header>

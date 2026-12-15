@extends('layouts.app')

@section('titulo', 'Nueva factura')

@section('contenido')
@php($lineas = old('lineas', [['descripcion' => '', 'cantidad' => 1, 'precio' => '', 'iva' => 21]]))

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Nueva factura <small class="text-muted fs-6">{{ $numero }}</small></h1>
    <a href="{{ route('facturas.index') }}" class="btn btn-link">Volver</a>
</div>


<form method="POST" action="{{ route('facturas.store') }}" class="card card-body">
    @csrf
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Cliente</label>
            <select name="cliente_id" class="form-select" required>
                <option value="">Elige un cliente</option>
                @foreach ($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected(old('cliente_id') == $cliente->id)>{{ $cliente->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Fecha</label>
            <input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">Vencimiento</label>
            <input type="date" name="vencimiento" value="{{ old('vencimiento', now()->addDays(30)->toDateString()) }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
                @foreach (\App\Models\Factura::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(old('estado', 'pendiente') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <h2 class="h5 mt-4">Líneas</h2>
    <table class="table align-middle">
        <thead>
            <tr><th>Concepto</th><th style="width:120px">Cantidad</th><th style="width:160px">Precio</th><th style="width:110px">IVA</th><th style="width:60px"></th></tr>
        </thead>
        <tbody id="lineas">
            @foreach ($lineas as $i => $linea)
                <tr>
                    <td><input type="text" name="lineas[{{ $i }}][descripcion]" value="{{ $linea['descripcion'] }}" class="form-control" required></td>
                    <td><input type="number" step="0.01" min="0.01" name="lineas[{{ $i }}][cantidad]" value="{{ $linea['cantidad'] }}" class="form-control" required></td>
                    <td><input type="number" step="0.01" min="0" name="lineas[{{ $i }}][precio]" value="{{ $linea['precio'] }}" class="form-control" required></td>
                    <td>
                        <select name="lineas[{{ $i }}][iva]" class="form-select">
                            @foreach (\App\Models\FacturaLinea::TIPOS_IVA as $tipo)
                                <option value="{{ $tipo }}" @selected((string) ($linea['iva'] ?? 21) === (string) $tipo)>{{ $tipo }} %</option>
                            @endforeach
                        </select>
                    </td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger quitar">✕</button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div><button type="button" id="agregar" class="btn btn-sm btn-outline-secondary">+ Añadir línea</button></div>

    <div class="mt-3">
        <label class="form-label">Notas (aparecen al pie del PDF)</label>
        <textarea name="notas" rows="2" class="form-control">{{ old('notas') }}</textarea>
    </div>

    <div class="mt-4"><button class="btn btn-danger">Guardar factura</button></div>
</form>
@endsection

@push('scripts')
<script>
    const cuerpo = document.getElementById('lineas');
    let indice = cuerpo.rows.length;

    document.getElementById('agregar').addEventListener('click', () => {
        const fila = cuerpo.rows[0].cloneNode(true);
        fila.querySelectorAll('select').forEach(sel => { sel.name = sel.name.replace(/\[\d+\]/, `[${indice}]`); sel.value = '21'; });
        fila.querySelectorAll('input').forEach(input => {
            input.name = input.name.replace(/\[\d+\]/, `[${indice}]`);
            input.value = input.name.includes('cantidad') ? 1 : '';
        });
        cuerpo.appendChild(fila);
        indice++;
    });

    cuerpo.addEventListener('click', e => {
        if (e.target.classList.contains('quitar') && cuerpo.rows.length > 1) {
            e.target.closest('tr').remove();
        }
    });
</script>
@endpush

@extends('layouts.app')

@section('titulo', 'Facturas')

@section('contenido')
@php($estilos = ['pendiente' => 'warning', 'pagada' => 'success', 'anulada' => 'secondary'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Facturas</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('facturas.reporte', request()->query()) }}" target="_blank" class="btn btn-outline-danger">
            Reporte PDF (horizontal)
        </a>
        <a href="{{ route('facturas.create') }}" class="btn btn-danger">Nueva factura</a>
    </div>
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Buscar</label>
            <input type="text" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" class="form-control" placeholder="Número o cliente">
        </div>
        <div class="col-md-2">
            <label class="form-label small">Estado</label>
            <select name="estado" class="form-select">
                <option value="">Todos</option>
                @foreach (\App\Models\Factura::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? '') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Cliente</label>
            <select name="cliente_id" class="form-select">
                <option value="">Todos</option>
                @foreach ($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected((string) ($filtros['cliente_id'] ?? '') === (string) $cliente->id)>{{ $cliente->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Desde</label>
            <input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small">Hasta</label>
            <input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="form-control">
        </div>
    </div>
    <div class="mt-2 d-flex gap-2">
        <button class="btn btn-sm btn-secondary">Filtrar</button>
        <a href="{{ route('facturas.index') }}" class="btn btn-sm btn-link">Limpiar</a>
        <span class="ms-auto small text-muted align-self-center">El reporte PDF usa los mismos filtros.</span>
    </div>
</form>

<div class="card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($facturas as $factura)
                    <tr>
                        <td><a href="{{ route('facturas.show', $factura) }}">{{ $factura->numero }}</a></td>
                        <td>{{ $factura->cliente->nombre }}</td>
                        <td>{{ $factura->fecha->format('d/m/Y') }}</td>
                        <td><span class="badge text-bg-{{ $estilos[$factura->estado] ?? 'light' }}">{{ $factura->estadoTexto() }}</span></td>
                        <td class="text-end">{{ \App\Services\GeneradorPdf::dinero($factura->total()) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('facturas.pdf', [$factura, 'modo' => 'ver']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Ver</a>
                            <a href="{{ route('facturas.pdf', [$factura, 'modo' => 'descargar']) }}" class="btn btn-sm btn-outline-danger">Descargar</a>
                            <form method="POST" action="{{ route('facturas.guardar', $factura) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Guardar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay facturas con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $facturas->links('pagination::bootstrap-5') }}

<div class="card mt-4">
    <div class="card-header">PDFs guardados en el servidor <small class="text-muted">(storage/app/private/facturas/{{ auth()->id() }})</small></div>
    <ul class="list-group list-group-flush">
        @forelse ($guardados as $pdf)
            <li class="list-group-item d-flex justify-content-between align-items-center @if(session('guardado') === $pdf['nombre']) list-group-item-success @endif">
                <span>
                    {{ $pdf['nombre'] }}
                    <small class="text-muted">· {{ number_format($pdf['tamano'] / 1024, 1, ',', '.') }} KB · {{ date('d/m/Y H:i', $pdf['fecha']) }}</small>
                </span>
                <span class="d-flex gap-2">
                    <a href="{{ route('pdfs.descargar', $pdf['nombre']) }}" class="btn btn-sm btn-outline-secondary">Descargar</a>
                    <form method="POST" action="{{ route('pdfs.eliminar', $pdf['nombre']) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                    </form>
                </span>
            </li>
        @empty
            <li class="list-group-item text-muted">Aún no has guardado ningún PDF. Pulsa «Guardar» en cualquier factura.</li>
        @endforelse
    </ul>
</div>
@endsection

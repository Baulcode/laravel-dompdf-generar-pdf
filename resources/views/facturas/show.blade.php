@extends('layouts.app')

@section('titulo', $factura->numero)

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Factura {{ $factura->numero }} <span class="badge text-bg-light fs-6">{{ $factura->estadoTexto() }}</span></h1>
    <a href="{{ route('facturas.index') }}" class="btn btn-link">Volver al listado</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Opciones del PDF</div>
            <form method="GET" action="{{ route('facturas.pdf', $factura) }}" target="_blank" class="card-body">
                <div class="mb-2">
                    <label class="form-label small">Tamaño de papel</label>
                    <select name="papel" class="form-select">
                        @foreach ($papeles as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Orientación</label>
                    <select name="orientacion" class="form-select">
                        @foreach ($orientaciones as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button name="modo" value="ver" class="btn btn-outline-secondary">Ver en el navegador</button>
                    <button name="modo" value="descargar" class="btn btn-danger">Descargar</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-body d-grid gap-2">
                <form method="POST" action="{{ route('facturas.guardar', $factura) }}" class="d-grid">
                    @csrf
                    <button class="btn btn-outline-danger">Guardar PDF en el servidor</button>
                </form>
                <a href="{{ route('facturas.vista-previa', $factura) }}" target="_blank" class="btn btn-outline-secondary">Ver plantilla como HTML</a>
            </div>
        </div>

        <dl class="mt-3 small">
            <dt>Cliente</dt><dd>{{ $factura->cliente->nombre }}</dd>
            <dt>Fecha</dt><dd>{{ $factura->fecha->format('d/m/Y') }}</dd>
            <dt>Líneas</dt><dd>{{ $factura->lineas->count() }}</dd>
            <dt>Total</dt><dd>{{ \App\Services\GeneradorPdf::dinero($factura->total()) }}</dd>
        </dl>
    </div>

    <div class="col-lg-8">
        <div class="ratio" style="--bs-aspect-ratio: 130%;">
            <iframe src="{{ route('facturas.pdf', [$factura, 'modo' => 'ver']) }}" class="border rounded bg-white" title="PDF de la factura"></iframe>
        </div>
    </div>
</div>
@endsection

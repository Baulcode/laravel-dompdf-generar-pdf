@extends('layouts.app')

@section('titulo', 'Panel admin')

@section('contenido')
@php($estilos = ['pendiente' => 'warning', 'pagada' => 'success', 'anulada' => 'secondary'])

<h1 class="h3 mb-3">Panel del administrador</h1>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Logotipo de la empresa</div>
            <div class="card-body">
                <div class="border rounded p-3 mb-3 text-center bg-white">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo actual" style="max-height:70px; max-width:100%">
                    @else
                        <span class="text-muted">Sin logo</span>
                    @endif
                    <div class="small text-muted mt-2">{{ $logoPropio ? 'Logo subido desde el panel' : 'Logo por defecto (public/img/logo.png)' }}</div>
                </div>
                <form method="POST" action="{{ route('admin.logo') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="logo" accept=".png,.jpg,.jpeg" class="form-control" required>
                    <div class="form-text">PNG o JPG, máximo 1 MB, entre 80×30 y 2000×1000 px. Se aplica a los nuevos PDF.</div>
                    <div class="d-flex gap-2 mt-2">
                        <button class="btn btn-danger">Subir logo</button>
                    </div>
                </form>
                @if ($logoPropio)
                    <form method="POST" action="{{ route('admin.logo.borrar') }}" class="mt-2">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link px-0">Restaurar el logo por defecto</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Usuarios</div>
            <ul class="list-group list-group-flush">
                @foreach ($usuarios as $u)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $u->name }} <small class="text-muted">{{ $u->email }}</small> @if ($u->is_admin)<span class="badge text-bg-dark">admin</span>@endif</span>
                        <a href="{{ route('admin.index', ['user_id' => $u->id]) }}">{{ $u->facturas_count }} facturas</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span>Todas las facturas</span>
        @if ($userId)<a href="{{ route('admin.index') }}" class="small">Quitar filtro</a>@endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Número</th><th>Usuario</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th class="text-center">Líneas</th><th class="text-end">Total</th><th class="text-end">PDF</th></tr>
            </thead>
            <tbody>
                @foreach ($facturas as $factura)
                    <tr>
                        <td>{{ $factura->numero }}</td>
                        <td>{{ $factura->user->name }}</td>
                        <td>{{ $factura->cliente->nombre }}</td>
                        <td>{{ $factura->fecha->format('d/m/Y') }}</td>
                        <td><span class="badge text-bg-{{ $estilos[$factura->estado] ?? 'light' }}">{{ $factura->estadoTexto() }}</span></td>
                        <td class="text-center">{{ $factura->lineas->count() }}</td>
                        <td class="text-end">{{ \App\Services\GeneradorPdf::dinero($factura->total()) }}</td>
                        <td class="text-end"><a href="{{ route('facturas.pdf', [$factura, 'modo' => 'ver']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $facturas->links('pagination::bootstrap-5') }}</div>
@endsection

<?php

use App\Http\Controllers\FacturaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/facturas');

Route::controller(FacturaController::class)->group(function () {
    Route::get('/facturas', 'index')->name('facturas.index');
    Route::get('/facturas/crear', 'create')->name('facturas.create');
    Route::post('/facturas', 'store')->name('facturas.store');
    Route::get('/facturas/reporte/pdf', 'reporte')->name('facturas.reporte');
    Route::get('/facturas/{factura}', 'show')->name('facturas.show');
    Route::get('/facturas/{factura}/pdf', 'pdf')->name('facturas.pdf');
    Route::get('/facturas/{factura}/vista-previa', 'vistaPrevia')->name('facturas.vista-previa');
    Route::post('/facturas/{factura}/guardar', 'guardar')->name('facturas.guardar');

    Route::get('/pdfs/{archivo}', 'descargarGuardado')->name('pdfs.descargar');
    Route::delete('/pdfs/{archivo}', 'eliminarGuardado')->name('pdfs.eliminar');
});

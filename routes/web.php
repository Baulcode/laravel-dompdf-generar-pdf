<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FacturaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/facturas');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::controller(FacturaController::class)->group(function () {
        Route::get('/facturas', 'index')->name('facturas.index');
        Route::get('/facturas/crear', 'create')->name('facturas.create');
        Route::post('/facturas', 'store')->name('facturas.store');
        Route::get('/facturas/reporte/pdf', 'reporte')->name('facturas.reporte');
        Route::get('/facturas/{factura}', 'show')->name('facturas.show');
        Route::get('/facturas/{factura}/pdf', 'pdf')->name('facturas.pdf');
        Route::get('/facturas/{factura}/vista-previa', 'vistaPrevia')->name('facturas.vista-previa');
        Route::post('/facturas/{factura}/guardar', 'guardar')->name('facturas.guardar');

        // PDFs guardados: siempre dentro de storage/app/private/facturas/{usuario}
        Route::get('/pdfs/{archivo}', 'descargarGuardado')->name('pdfs.descargar');
        Route::delete('/pdfs/{archivo}', 'eliminarGuardado')->name('pdfs.eliminar');
    });

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/logo', [AdminController::class, 'logo'])->name('logo');
        Route::delete('/logo', [AdminController::class, 'borrarLogo'])->name('logo.borrar');
    });
});

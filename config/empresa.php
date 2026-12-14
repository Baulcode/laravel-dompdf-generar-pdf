<?php

// Datos del emisor que aparecen en la cabecera de las facturas PDF.
return [
    'nombre' => env('EMPRESA_NOMBRE', 'Baulcode Soluciones S.L.'),
    'documento' => env('EMPRESA_DOCUMENTO', 'B-12345678'),
    'direccion' => env('EMPRESA_DIRECCION', 'Calle Mayor 123, 28013 Madrid'),
    'telefono' => env('EMPRESA_TELEFONO', '+34 910 000 000'),
    'email' => env('EMPRESA_EMAIL', 'facturacion@ejemplo.com'),
    'web' => env('EMPRESA_WEB', 'www.ejemplo.com'),
    'logo' => public_path('img/logo.png'),
    'moneda' => env('EMPRESA_MONEDA', '€'),
];

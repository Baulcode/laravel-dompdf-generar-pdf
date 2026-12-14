# Generar PDF en Laravel 13 con DomPDF: facturas y reportes

Proyecto de ejemplo en Laravel 13 que genera PDFs a partir de vistas Blade con [DomPDF](https://github.com/dompdf/dompdf) mediante el paquete [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) 3.x. Trabaja sobre un pequeño módulo de **facturación** (clientes, facturas y líneas de factura): crea facturas, las muestra en el navegador o las descarga en PDF con logo, cabecera y pie fijos, numeración «Página X de Y» y sello de agua, las guarda en el servidor y genera un reporte horizontal con los filtros del listado.

Usa SQLite y Bootstrap por CDN: no hace falta configurar MySQL ni ejecutar npm.

![Factura en PDF generada con DomPDF](docs/capturas/factura-pdf-dompdf.png)

## Características

- PDF de **factura** desde una vista Blade (`Pdf::loadView`) con logo, datos del emisor, datos del cliente, líneas, subtotal, IVA y total.
- **Ver en el navegador** (`stream`, inline) o **descargar** (`download`, attachment) con un nombre de archivo personalizado (`factura-F-2026-0001.pdf`).
- Elección de **tamaño de papel** (A4, Carta, Oficio) y **orientación** (vertical u horizontal) desde un formulario.
- **Cabecera y pie fijos** en todas las páginas con `position: fixed` y márgenes de `@page`.
- **Numeración «Página X de Y»** dibujada en el canvas de DomPDF con `page_text()`, sin habilitar PHP incrustado.
- **Saltos de página automáticos**: la cabecera de la tabla (`<thead>`) se repite en cada página y el bloque de totales nunca se parte (`page-break-inside: avoid`).
- **Sello de agua** «PAGADA» o «ANULADA» según el estado de la factura.
- **Logo en base64**: no depende de `chroot`, rutas absolutas ni `isRemoteEnabled` (evita el error *Image not found or type unknown*).
- Fuente **DejaVu Sans** con tildes, ñ y el símbolo €, y **subconjunto de fuentes** activado: una factura pesa unos 35 KB en lugar de casi 900 KB.
- **Metadatos** del PDF (título, autor y creador) con `addInfo()`.
- **Guardar el PDF en el servidor** (`storage/app/private/facturas`), listar los guardados, descargarlos y eliminarlos, con protección contra rutas del tipo `../`.
- **Reporte horizontal** (A4 apaisado) con todas las facturas que cumplen los filtros del listado y totales por estado.
- **Vista previa HTML** de la plantilla para maquetar y depurar el diseño sin generar el PDF.
- Alta de facturas con líneas dinámicas, validación en español y numeración correlativa por año (`F-2026-0001`).
- Seeder con 8 clientes y 31 facturas, una de ellas con 45 líneas para ver el salto de página.
- 14 pruebas con PHPUnit (stream, descarga, papel y orientación, varias páginas, guardado, reporte, validación).

## Requisitos

- PHP 8.2+ (el proyecto usa Laravel 13, que pide PHP 8.3 o superior)
- Composer
- Extensión SQLite de PHP (`pdo_sqlite`)
- Extensiones de PHP que necesita DomPDF: `dom`, `mbstring` y `gd` (para las imágenes PNG)

## Instalación

1. Clona el repositorio:

   ```bash
   git clone https://github.com/Baulcode/laravel-dompdf-generar-pdf.git
   ```

2. Entra en la carpeta del proyecto:

   ```bash
   cd laravel-dompdf-generar-pdf
   ```

3. Instala las dependencias:

   ```bash
   composer install
   ```

4. Copia el archivo de entorno:

   ```bash
   cp .env.example .env
   ```

5. Genera la clave de la aplicación:

   ```bash
   php artisan key:generate
   ```

6. Crea la base de datos SQLite (si `php artisan migrate` no te ofrece crearla):

   ```bash
   touch database/database.sqlite
   ```

7. Crea las tablas y carga los datos de ejemplo:

   ```bash
   php artisan migrate --seed
   ```

8. Arranca el servidor:

   ```bash
   php artisan serve
   ```

9. Abre http://127.0.0.1:8000 en el navegador.

No necesitas usuario ni contraseña: la aplicación no tiene login. Los datos del emisor (nombre, NIF, dirección, moneda…) se cambian con las variables `EMPRESA_*` del archivo `.env`, y el logo en `public/img/logo.png`.

Para ejecutar las pruebas:

```bash
php artisan test
```

## Uso

- **Listado de facturas** (`/facturas`): búsqueda por número o cliente y filtros por estado, cliente y rango de fechas. Cada fila tiene los botones *Ver* (abre el PDF en otra pestaña) y *Descargar*. El botón *Reporte PDF (horizontal)* genera un informe con los mismos filtros. Al final aparecen los PDFs guardados en el servidor.
- **Detalle de la factura** (`/facturas/{id}`): vista previa del PDF incrustada, formulario para elegir papel y orientación, botón para guardar el PDF en el servidor y enlace a la plantilla en HTML.
- **Nueva factura** (`/facturas/crear`): cliente, fechas, estado, IVA y tantas líneas como necesites.

| Factura de varias páginas | Carta horizontal con sello |
|---|---|
| ![Segunda página con la cabecera de la tabla repetida](docs/capturas/factura-pagina-2.png) | ![Factura en papel Carta horizontal con sello PAGADA](docs/capturas/factura-carta-horizontal-pagada.png) |

![Reporte de facturas en A4 horizontal](docs/capturas/reporte-facturas-horizontal.png)

El código principal está en:

- `app/Services/GeneradorPdf.php`: opciones de DomPDF, papel, numeración de páginas, guardado.
- `app/Http/Controllers/FacturaController.php`: rutas de ver, descargar, guardar y reporte.
- `resources/views/pdf/`: plantillas Blade del PDF (`factura`, `reporte`, `cabecera`, `estilos`).

## Artículos relacionados

| Artículos relacionados | |
|---|---|
| [Cómo generar archivos PDF en Laravel con DomPDF: instalación y ejemplos prácticos paso a paso](https://www.baulphp.com/blog/generar-pdf-laravel-dompdf/) | [mPDF vs DomPDF en Laravel: ¿Cuál es la mejor opción para generar PDFs en 2026?](https://www.baulphp.com/blog/mpdf-vs-dompdf-laravel/) |
| [3 formas de configurar Header y Footer DOMPDF](https://www.baulphp.com/blog/3-formas-de-configurar-header-y-footer-dompdf/) | [Image not found or type unknown en DOMPDF](https://www.baulphp.com/blog/image-not-found-or-type-unknown-en-dompdf/) |
| [Forzar descarga DOMPDF PHP](https://www.baulphp.com/blog/forzar-descarga-dompdf-php/) | [Nombre de archivo personalizados DomPDF](https://www.baulphp.com/blog/nombre-de-archivo-personalizados-dompdf/) |
| [Tabla con estilos CSS en DOMPDF](https://www.baulphp.com/download/tabla-con-estilos-css-en-dompdf/) | [Facturas usando PHP y MySQL: Descargar](https://www.baulphp.com/download/facturas-usando-php-y-mysql-descargar/) |

## Licencia

Este proyecto se distribuye bajo la licencia [MIT](https://opensource.org/licenses/MIT).

# Factura PDF en Laravel con DomPDF: encabezado, tablas y logotipo

Proyecto de ejemplo en Laravel 13 que genera facturas en PDF a partir de una vista Blade dedicada
(`resources/views/pdf/factura.blade.php`) con [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) 3.x.
Cada PDF lleva **encabezado con logotipo**, datos de la empresa y número y fecha de la factura, una **tabla de
líneas con IVA por línea** y totales, la **cabecera de la tabla repetida** en cada página y el pie
**«Página X de Y»**. Incluye login, Policy para que cada usuario solo vea sus facturas y un panel de
administración para cambiar el logotipo.

Usa SQLite y Bootstrap por CDN: no hace falta configurar MySQL ni ejecutar npm.

![Factura PDF en Laravel: proyecto gratis con encabezado, tablas y logotipo](docs/capturas/portada-factura-pdf-laravel.png)

## Características

- **Login** con 3 usuarios de prueba (uno administrador).
- Módulo de **facturas**: clientes, facturas y líneas (concepto, cantidad, precio e IVA), con listado, filtros, detalle y alta con líneas dinámicas.
- PDF con `Pdf::loadView()` desde una plantilla Blade propia, separada de las vistas de la web.
- **Encabezado** fijo en todas las páginas con logotipo, datos de la empresa y número y fecha de la factura.
- **Tabla de líneas** con IVA por línea (21, 10, 4 o 0 %) y totales: base imponible, IVA desglosado por tipo y total.
- **Cabecera de tabla repetida** en cada página (`thead { display: table-header-group }`) y bloque de totales que nunca se parte.
- Pie con **«Página X de Y»** dibujado en el canvas de DomPDF con `page_text()`, sin activar PHP incrustado.
- Fuente **DejaVu Sans** con tildes, ñ y símbolo €, y subconjunto de fuentes activado (una factura pesa unos 35 KB).
- **Logotipo en base64**: no depende de rutas remotas, `chroot` ni `isRemoteEnabled` (evita *Image not found or type unknown*); su tamaño lo controla el CSS.
- Tres formas de entrega: **vista previa** en el navegador (`stream`), **descarga** (`download`) y **guardado** en `storage/app/private/facturas/{usuario}` con enlace de descarga posterior.
- **Panel del admin**: todas las facturas de todos los usuarios y **subida del logotipo** (PNG o JPG, máx. 1 MB, entre 80×30 y 2000×1000 px) que se aplica a los nuevos PDF.
- **Policy** (`FacturaPolicy`): cada usuario solo ve, descarga y guarda sus facturas (403 en caso contrario); los PDF guardados se buscan siempre en la carpeta del usuario.
- Tamaño de papel (A4, Carta, Oficio), orientación, sello de agua «PAGADA»/«ANULADA» y reporte horizontal con los filtros del listado.
- Seeder con 3 usuarios, 8 clientes y 15 facturas, dos de ellas con 45 y 30 líneas para generar varias páginas.
- 19 tests de Feature: `Content-Type: application/pdf` y contenido que empieza por `%PDF`, texto extraído con [smalot/pdfparser](https://github.com/smalot/pdfparser) (encabezado, líneas y total correcto), descarga autorizada y prohibida (403), guardado con `Storage::fake()`, varias páginas con la cabecera repetida y subida del logo.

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

Usuarios de prueba (contraseña `password` en los tres):

| Email | Rol |
|---|---|
| `admin@example.com` | Administrador (panel y logotipo) |
| `laura@example.com` | Usuaria con 6 facturas (una de 45 líneas) |
| `carlos@example.com` | Usuario con 6 facturas (una de 30 líneas) |

Los datos del emisor (nombre, NIF, dirección, moneda…) se cambian con las variables `EMPRESA_*` del archivo `.env`.

Para ejecutar las pruebas:

```bash
php artisan test
```

## Uso

- **Mis facturas** (`/facturas`): búsqueda y filtros por estado, cliente y fechas. Cada fila tiene los botones
  **Ver** (abre el PDF en el navegador), **Descargar** y **Guardar** (lo guarda en el servidor). Debajo aparecen
  los PDF guardados, con enlace para descargarlos o eliminarlos.

  ![Listado de facturas en Laravel con los botones Ver, Descargar y Guardar y un PDF guardado en el servidor](docs/capturas/listado-facturas-ver-descargar-guardar.png)

- **El PDF de la factura**: encabezado con el logotipo, los datos de la empresa y el número y la fecha; datos del
  cliente; tabla de líneas con IVA y totales con el IVA desglosado por tipo.

  ![Factura PDF generada en Laravel con DomPDF: logotipo, encabezado con datos de la empresa y del cliente, líneas con IVA y totales](docs/capturas/factura-pdf-laravel-encabezado-logo.png)

- **Facturas de varias páginas**: la cabecera de la tabla se repite en cada página, los totales no se parten y el pie
  muestra «Página X de Y».

  ![Página 2 de una factura PDF en Laravel con la cabecera de la tabla repetida, los totales y el pie Página 2 de 2](docs/capturas/factura-pdf-pagina-2-totales.png)

- **Detalle** (`/facturas/{id}`): vista previa incrustada, tamaño de papel y orientación, guardar y ver la plantilla como HTML.
- **Nueva factura** (`/facturas/crear`): cliente, fechas, estado y tantas líneas como necesites, cada una con su IVA.
- **Panel admin** (`/admin`, solo `admin@example.com`): todas las facturas con su usuario y subida del logotipo de la empresa.

El código principal está en:

- `app/Services/GeneradorPdf.php`: opciones de DomPDF, papel, numeración de páginas, logo en base64 y guardado.
- `app/Http/Controllers/FacturaController.php`: ver, descargar, guardar y reporte.
- `app/Policies/FacturaPolicy.php`: quién puede ver y descargar cada factura.
- `resources/views/pdf/`: plantillas Blade del PDF (`factura`, `reporte`, `cabecera`, `estilos`).

## Artículos relacionados

| Artículos relacionados | |
|---|---|
| [Generar PDF en Laravel con DomPDF: guía paso a paso](https://www.baulphp.com/blog/generar-pdf-laravel-dompdf/) | [mPDF vs DomPDF en Laravel: ¿Cuál es la mejor opción para generar PDFs en 2026?](https://www.baulphp.com/blog/mpdf-vs-dompdf-laravel/) |
| [3 formas de configurar Header y Footer DOMPDF](https://www.baulphp.com/blog/3-formas-de-configurar-header-y-footer-dompdf/) | [Image not found or type unknown en DOMPDF](https://www.baulphp.com/blog/image-not-found-or-type-unknown-en-dompdf/) |
| [Nombre de archivo personalizados DomPDF](https://www.baulphp.com/blog/nombre-de-archivo-personalizados-dompdf/) | [Proteger archivos privados y descargas en Laravel paso a paso](https://www.baulphp.com/blog/proteger-archivos-privados-descargas-laravel/) |
| [Tabla con estilos CSS en DOMPDF](https://www.baulphp.com/download/tabla-con-estilos-css-en-dompdf/) | [Facturas usando PHP y MySQL: Descargar](https://www.baulphp.com/download/facturas-usando-php-y-mysql-descargar/) |

## Licencia

Este proyecto se distribuye bajo la licencia [MIT](https://opensource.org/licenses/MIT).

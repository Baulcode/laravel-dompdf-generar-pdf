<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class FacturaPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** Factura del usuario autenticado con N líneas de 2 × 50 € al 21 %. */
    private function factura(string $estado = 'pendiente', int $lineas = 2, string $numero = 'F-2026-0007', ?User $user = null): Factura
    {
        $user ??= $this->user;
        $factura = Factura::factory()->create([
            'user_id' => $user->id,
            'cliente_id' => Cliente::factory()->create(['user_id' => $user->id, 'nombre' => 'Academia Ñandú S.L.'])->id,
            'estado' => $estado,
            'numero' => $numero,
        ]);
        for ($i = 1; $i <= $lineas; $i++) {
            $factura->lineas()->create(['descripcion' => "Servicio {$i}", 'cantidad' => 2, 'precio' => 50, 'iva' => 21]);
        }

        return $factura;
    }

    /** Texto y número de páginas del PDF, extraídos con smalot/pdfparser. */
    private function leerPdf(string $contenido): array
    {
        $pdf = (new Parser)->parseContent($contenido);

        return [$pdf->getText(), count($pdf->getPages())];
    }

    /** Ancho y alto (en puntos) de la primera página. */
    private function medidas(string $pdf): array
    {
        preg_match('#/MediaBox \[([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)\]#', $pdf, $m);

        return [round((float) $m[3]), round((float) $m[4])];
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        auth()->logout();

        $this->get('/facturas')->assertRedirect('/login');
        $this->get(route('facturas.pdf', $this->factura()))->assertRedirect('/login');
    }

    public function test_login_con_usuario_de_prueba(): void
    {
        auth()->logout();
        User::factory()->create(['email' => 'laura@example.com']);

        $this->post('/login', ['email' => 'laura@example.com', 'password' => 'password'])->assertRedirect('/facturas');
        $this->assertAuthenticated();
    }

    public function test_el_listado_solo_muestra_las_facturas_del_usuario(): void
    {
        $mia = $this->factura('pagada');
        $ajena = $this->factura('pendiente', 1, 'F-2026-0099', User::factory()->create());

        $this->get('/facturas')->assertOk()
            ->assertSee($mia->numero)->assertDontSee($ajena->numero)
            ->assertSee('Ver')->assertSee('Descargar')->assertSee('Guardar');
        $this->get('/facturas?estado=pendiente')->assertOk()->assertDontSee($mia->numero);
    }

    public function test_ver_pdf_en_el_navegador(): void
    {
        $respuesta = $this->get(route('facturas.pdf', $this->factura()));

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_descargar_pdf_con_nombre_de_archivo(): void
    {
        $respuesta = $this->get(route('facturas.pdf', [$this->factura(), 'modo' => 'descargar']));

        $respuesta->assertOk()->assertDownload('factura-F-2026-0007.pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_el_texto_del_pdf_tiene_encabezado_lineas_y_totales(): void
    {
        config(['empresa.nombre' => 'Baulcode Soluciones S.L.']);
        $factura = $this->factura('pendiente', 3);
        $factura->lineas()->create(['descripcion' => 'Libro técnico', 'cantidad' => 1, 'precio' => 100, 'iva' => 4]);

        [$texto] = $this->leerPdf($this->get(route('facturas.pdf', $factura))->getContent());

        // Encabezado: empresa, número y fecha de la factura, cliente (con ñ).
        $this->assertStringContainsString('Baulcode Soluciones S.L.', $texto);
        $this->assertStringContainsString('F-2026-0007', $texto);
        $this->assertStringContainsString($factura->fecha->format('d/m/Y'), $texto);
        $this->assertStringContainsString('Academia Ñandú S.L.', $texto);

        // Líneas
        $this->assertStringContainsString('Servicio 1', $texto);
        $this->assertStringContainsString('Servicio 3', $texto);
        $this->assertStringContainsString('Libro técnico', $texto);

        // Totales: base 3×100 + 100 = 400 €; IVA 21 % de 300 = 63 €; IVA 4 % de 100 = 4 €; total 467 €.
        $this->assertStringContainsString('400,00 €', $texto);
        $this->assertStringContainsString('63,00 €', $texto);
        $this->assertStringContainsString('4,00 €', $texto);
        $this->assertStringContainsString('467,00 €', $texto);
        $this->assertSame(467.0, $factura->fresh('lineas')->total());

        $this->assertStringContainsString('Página 1 de 1', $texto);
    }

    public function test_factura_larga_ocupa_varias_paginas_con_numeracion(): void
    {
        [, $paginasCorta] = $this->leerPdf($this->get(route('facturas.pdf', $this->factura()))->getContent());
        [$texto, $paginasLarga] = $this->leerPdf($this->get(route('facturas.pdf', $this->factura('pendiente', 60, 'F-2026-0008')))->getContent());

        $this->assertSame(1, $paginasCorta);
        $this->assertGreaterThan(1, $paginasLarga);
        $this->assertStringContainsString("Página 2 de {$paginasLarga}", $texto);
        // La cabecera de la tabla se repite: «Concepto» aparece una vez por página.
        $this->assertSame($paginasLarga, substr_count($texto, 'Concepto'));
    }

    public function test_otro_usuario_recibe_403(): void
    {
        $ajena = $this->factura('pendiente', 1, 'F-2026-0050', User::factory()->create());

        $this->get(route('facturas.show', $ajena))->assertForbidden();
        $this->get(route('facturas.pdf', $ajena))->assertForbidden();
        $this->get(route('facturas.pdf', [$ajena, 'modo' => 'descargar']))->assertForbidden();
        $this->get(route('facturas.vista-previa', $ajena))->assertForbidden();
        $this->post(route('facturas.guardar', $ajena))->assertForbidden();
    }

    public function test_el_admin_puede_ver_cualquier_factura(): void
    {
        $factura = $this->factura();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('facturas.pdf', $factura))->assertOk();
    }

    public function test_guardar_pdf_en_disco_y_descargarlo_despues(): void
    {
        $factura = $this->factura();
        $ruta = "facturas/{$this->user->id}/factura-F-2026-0007.pdf";

        $this->from('/facturas')->post(route('facturas.guardar', $factura))->assertRedirect('/facturas');

        Storage::disk('local')->assertExists($ruta);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($ruta));
        $this->get('/facturas')->assertSee('factura-F-2026-0007.pdf');
        $this->get(route('pdfs.descargar', 'factura-F-2026-0007.pdf'))->assertOk()->assertDownload('factura-F-2026-0007.pdf');

        // Otro usuario no ve ni descarga ese PDF: busca en su propia carpeta.
        $this->actingAs(User::factory()->create())->get(route('pdfs.descargar', 'factura-F-2026-0007.pdf'))->assertNotFound();

        $this->actingAs($this->user)->delete(route('pdfs.eliminar', 'factura-F-2026-0007.pdf'))->assertRedirect();
        Storage::disk('local')->assertMissing($ruta);
    }

    public function test_no_permite_descargar_archivos_fuera_de_la_carpeta(): void
    {
        Storage::disk('local')->put('secreto.txt', 'x');

        $this->get('/pdfs/secreto.txt')->assertNotFound();
        $this->get('/pdfs/..%2F..%2Fsecreto.pdf')->assertNotFound();
        $this->get('/pdfs/no-existe.pdf')->assertNotFound();
    }

    public function test_tamano_de_papel_y_orientacion(): void
    {
        $factura = $this->factura();

        $a4 = $this->get(route('facturas.pdf', $factura))->getContent();
        $carta = $this->get(route('facturas.pdf', [$factura, 'papel' => 'letter', 'orientacion' => 'landscape']))->getContent();

        $this->assertSame([595.0, 842.0], $this->medidas($a4));
        $this->assertSame([792.0, 612.0], $this->medidas($carta));
        $this->get(route('facturas.pdf', [$factura, 'papel' => 'a0']))->assertSessionHasErrors('papel');
    }

    public function test_reporte_pdf_horizontal_solo_con_mis_facturas(): void
    {
        $this->factura('pagada');
        $this->factura('pagada', 1, 'F-2026-0077', User::factory()->create());

        $respuesta = $this->get(route('facturas.reporte', ['estado' => 'pagada']));

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame([842.0, 595.0], $this->medidas($respuesta->getContent()));
        [$texto] = $this->leerPdf($respuesta->getContent());
        $this->assertStringContainsString('F-2026-0007', $texto);
        $this->assertStringNotContainsString('F-2026-0077', $texto);
    }

    public function test_crear_factura_con_iva_por_linea(): void
    {
        $cliente = Cliente::factory()->create(['user_id' => $this->user->id]);

        $this->post(route('facturas.store'), [
            'cliente_id' => $cliente->id,
            'fecha' => '2026-12-14',
            'vencimiento' => '2027-01-13',
            'estado' => 'pendiente',
            'lineas' => [
                ['descripcion' => 'Diseño web', 'cantidad' => 1, 'precio' => 500, 'iva' => 21],
                ['descripcion' => 'Catering', 'cantidad' => 2, 'precio' => 50, 'iva' => 10],
            ],
        ])->assertRedirect();

        $factura = Factura::with('lineas')->firstOrFail();
        $this->assertSame($this->user->id, $factura->user_id);
        $this->assertSame('F-2026-0001', $factura->numero);
        $this->assertSame(600.0, $factura->subtotal());
        $this->assertSame(115.0, $factura->impuesto());   // 105 + 10
        $this->assertSame(715.0, $factura->total());
    }

    public function test_crear_factura_valida_los_datos_y_el_cliente_propio(): void
    {
        $clienteAjeno = Cliente::factory()->create();

        $this->post(route('facturas.store'), [
            'cliente_id' => $clienteAjeno->id,
            'fecha' => '2026-12-14',
            'vencimiento' => '2026-12-01',
            'estado' => 'otro',
            'lineas' => [['descripcion' => '', 'cantidad' => 0, 'precio' => 10, 'iva' => 7]],
        ])->assertSessionHasErrors(['cliente_id', 'vencimiento', 'estado', 'lineas.0.descripcion', 'lineas.0.cantidad', 'lineas.0.iva']);

        $this->assertSame(0, Factura::count());
    }

    public function test_numeracion_correlativa_por_anio(): void
    {
        Factura::factory()->create(['numero' => 'F-2026-0041']);
        Factura::factory()->create(['numero' => 'F-2025-0100']);

        $this->assertSame('F-2026-0042', Factura::siguienteNumero(2026));
        $this->assertSame('F-2027-0001', Factura::siguienteNumero(2027));
    }

    public function test_panel_admin_lista_todas_las_facturas(): void
    {
        $this->factura();
        $otra = $this->factura('pagada', 1, 'F-2026-0060', User::factory()->create());

        $this->get('/admin')->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin')->assertOk()->assertSee('F-2026-0007')->assertSee($otra->numero);
    }

    public function test_admin_sube_logo_y_se_usa_en_los_nuevos_pdf(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $logo = UploadedFile::fake()->image('logo.png', 400, 120);

        $this->actingAs($admin)->post(route('admin.logo'), ['logo' => $logo])->assertRedirect()->assertSessionHasNoErrors();

        Storage::disk('local')->assertExists('empresa/logo.png');
        $base64 = app(\App\Services\GeneradorPdf::class)->logoBase64();
        $this->assertStringStartsWith('data:image/png;base64,', $base64);
        $this->assertSame(Storage::disk('local')->get('empresa/logo.png'), base64_decode(substr($base64, strlen('data:image/png;base64,'))));

        // La vista previa HTML del PDF lleva el logo subido.
        $this->get(route('facturas.vista-previa', $this->factura()))->assertSee($base64, false);
    }

    public function test_logo_valida_tipo_tamano_y_dimensiones(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('admin.logo'), ['logo' => UploadedFile::fake()->create('logo.gif', 10, 'image/gif')])->assertSessionHasErrors('logo');
        $this->post(route('admin.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 400, 120)->size(2048)])->assertSessionHasErrors('logo');
        $this->post(route('admin.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 20, 20)])->assertSessionHasErrors('logo');

        $this->actingAs($this->user)->post(route('admin.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 400, 120)])->assertForbidden();
        Storage::disk('local')->assertMissing('empresa/logo.png');
    }
}

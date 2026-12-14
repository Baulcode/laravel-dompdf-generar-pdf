<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Factura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FacturaPdfTest extends TestCase
{
    use RefreshDatabase;

    private function factura(string $estado = 'pendiente', int $lineas = 2, string $numero = 'F-2026-0007'): Factura
    {
        $factura = Factura::factory()->create(['estado' => $estado, 'numero' => $numero]);
        for ($i = 1; $i <= $lineas; $i++) {
            $factura->lineas()->create(['descripcion' => "Servicio {$i}", 'cantidad' => 2, 'precio' => 50]);
        }

        return $factura;
    }

    /** Ancho y alto (en puntos) de la primera página. */
    private function medidas(string $pdf): array
    {
        preg_match('#/MediaBox \[([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)\]#', $pdf, $m);

        return [round((float) $m[3]), round((float) $m[4])];
    }

    private function paginas(string $pdf): int
    {
        return preg_match_all('#/Type\s*/Page[^s]#', $pdf);
    }

    public function test_la_portada_redirige_al_listado(): void
    {
        $this->get('/')->assertRedirect('/facturas');
    }

    public function test_el_listado_muestra_y_filtra_facturas(): void
    {
        $pagada = $this->factura('pagada');
        $otra = Factura::factory()->create(['numero' => 'F-2026-0099', 'estado' => 'pendiente']);

        $this->get('/facturas')->assertOk()->assertSee($pagada->numero)->assertSee($otra->numero);
        $this->get('/facturas?estado=pagada')->assertOk()->assertSee($pagada->numero)->assertDontSee($otra->numero);
    }

    public function test_ver_pdf_en_el_navegador(): void
    {
        $factura = $this->factura();

        $respuesta = $this->get(route('facturas.pdf', $factura));

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $respuesta->getContent());
    }

    public function test_descargar_pdf_con_nombre_de_archivo(): void
    {
        $factura = $this->factura();

        $respuesta = $this->get(route('facturas.pdf', [$factura, 'modo' => 'descargar']));

        $respuesta->assertOk()->assertDownload('factura-F-2026-0007.pdf');
    }

    public function test_tamano_de_papel_y_orientacion(): void
    {
        $factura = $this->factura();

        $a4 = $this->get(route('facturas.pdf', $factura))->getContent();
        $carta = $this->get(route('facturas.pdf', [$factura, 'papel' => 'letter', 'orientacion' => 'landscape']))->getContent();

        $this->assertSame([595.0, 842.0], $this->medidas($a4));     // A4 vertical
        $this->assertSame([792.0, 612.0], $this->medidas($carta));  // Carta horizontal
    }

    public function test_opciones_invalidas_se_rechazan(): void
    {
        $factura = $this->factura();

        $this->get(route('facturas.pdf', [$factura, 'papel' => 'a0']))->assertSessionHasErrors('papel');
    }

    public function test_factura_larga_ocupa_varias_paginas(): void
    {
        $corta = $this->get(route('facturas.pdf', $this->factura()))->getContent();
        $larga = $this->get(route('facturas.pdf', $this->factura('pendiente', 60, 'F-2026-0008')))->getContent();

        $this->assertSame(1, $this->paginas($corta));
        $this->assertGreaterThan(1, $this->paginas($larga));
    }

    public function test_guardar_pdf_en_el_servidor_y_descargarlo(): void
    {
        Storage::fake('local');
        $factura = $this->factura();

        $this->from(route('facturas.show', $factura))
            ->post(route('facturas.guardar', $factura))
            ->assertRedirect(route('facturas.show', $factura));

        Storage::disk('local')->assertExists('facturas/factura-F-2026-0007.pdf');
        $this->get('/facturas')->assertSee('factura-F-2026-0007.pdf');
        $this->get(route('pdfs.descargar', 'factura-F-2026-0007.pdf'))->assertOk()->assertDownload('factura-F-2026-0007.pdf');

        $this->delete(route('pdfs.eliminar', 'factura-F-2026-0007.pdf'))->assertRedirect();
        Storage::disk('local')->assertMissing('facturas/factura-F-2026-0007.pdf');
    }

    public function test_no_permite_descargar_archivos_fuera_de_la_carpeta(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('secreto.txt', 'x');

        $this->get('/pdfs/secreto.txt')->assertNotFound();
        $this->get('/pdfs/no-existe.pdf')->assertNotFound();
    }

    public function test_reporte_pdf_horizontal(): void
    {
        $this->factura('pagada');

        $respuesta = $this->get(route('facturas.reporte', ['estado' => 'pagada']));

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame([842.0, 595.0], $this->medidas($respuesta->getContent()));
    }

    public function test_vista_previa_html_muestra_totales(): void
    {
        $factura = $this->factura('pagada');

        $this->get(route('facturas.vista-previa', $factura))
            ->assertOk()
            ->assertSee('F-2026-0007')
            ->assertSee('200,00 €')   // subtotal: 2 líneas x 2 x 50
            ->assertSee('42,00 €')    // IVA 21 %
            ->assertSee('242,00 €')
            ->assertSee('PAGADA');
    }

    public function test_crear_factura_con_lineas(): void
    {
        $cliente = Cliente::factory()->create();

        $this->post(route('facturas.store'), [
            'cliente_id' => $cliente->id,
            'fecha' => '2026-12-14',
            'vencimiento' => '2027-01-13',
            'estado' => 'pendiente',
            'impuesto_porcentaje' => 21,
            'lineas' => [
                ['descripcion' => 'Diseño web', 'cantidad' => 1, 'precio' => 500],
                ['descripcion' => 'Hosting', 'cantidad' => 12, 'precio' => 10],
            ],
        ])->assertRedirect();

        $factura = Factura::with('lineas')->firstOrFail();
        $this->assertSame('F-2026-0001', $factura->numero);
        $this->assertCount(2, $factura->lineas);
        $this->assertSame(750.2, $factura->total());
    }

    public function test_crear_factura_valida_los_datos(): void
    {
        $this->post(route('facturas.store'), [
            'fecha' => '2026-12-14',
            'vencimiento' => '2026-12-01',
            'estado' => 'otro',
            'impuesto_porcentaje' => 21,
            'lineas' => [['descripcion' => '', 'cantidad' => 0, 'precio' => 10]],
        ])->assertSessionHasErrors(['cliente_id', 'vencimiento', 'estado', 'lineas.0.descripcion', 'lineas.0.cantidad']);

        $this->assertSame(0, Factura::count());
    }

    public function test_numeracion_correlativa_por_anio(): void
    {
        Factura::factory()->create(['numero' => 'F-2026-0041']);
        Factura::factory()->create(['numero' => 'F-2025-0100']);

        $this->assertSame('F-2026-0042', Factura::siguienteNumero(2026));
        $this->assertSame('F-2027-0001', Factura::siguienteNumero(2027));
    }
}

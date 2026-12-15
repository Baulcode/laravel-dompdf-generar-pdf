<?php

namespace App\Services;

use App\Models\Factura;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Centraliza la creación de PDFs con DomPDF: papel, orientación,
 * metadatos, numeración de páginas y guardado en disco.
 */
class GeneradorPdf
{
    public const PAPELES = ['a4' => 'A4', 'letter' => 'Carta', 'legal' => 'Oficio (Legal)'];

    public const ORIENTACIONES = ['portrait' => 'Vertical', 'landscape' => 'Horizontal'];

    /** Carpeta del disco "local" donde se guardan los PDFs: facturas/{usuario}/factura-F-2026-0001.pdf */
    public const CARPETA = 'facturas';

    /** Logo subido por el admin (disco local); si no existe se usa public/img/logo.png. */
    public const LOGO = 'empresa/logo';

    public function factura(Factura $factura, string $papel = 'a4', string $orientacion = 'portrait'): DomPdf
    {
        $factura->loadMissing('cliente', 'lineas');

        $pdf = Pdf::loadView('pdf.factura', [
            'factura' => $factura,
            'empresa' => config('empresa'),
            'logo' => $this->logoBase64(),
        ]);

        $this->configurar($pdf, $papel, $orientacion, "Factura {$factura->numero}");

        return $this->numerarPaginas($pdf);
    }

    public function reporte(Collection $facturas, array $filtros = []): DomPdf
    {
        $pdf = Pdf::loadView('pdf.reporte', [
            'facturas' => $facturas,
            'filtros' => $filtros,
            'empresa' => config('empresa'),
            'logo' => $this->logoBase64(),
        ]);

        $this->configurar($pdf, 'a4', 'landscape', 'Reporte de facturas');

        return $this->numerarPaginas($pdf);
    }

    /** Genera la factura y la guarda en storage/app/private/facturas. Devuelve la ruta relativa. */
    public function guardar(Factura $factura): string
    {
        $ruta = self::carpetaDe($factura->user_id).'/'.$this->nombreArchivo($factura);
        Storage::disk('local')->put($ruta, $this->factura($factura)->output());

        return $ruta;
    }

    public function nombreArchivo(Factura $factura): string
    {
        return 'factura-'.$factura->numero.'.pdf';
    }

    public static function carpetaDe(int $userId): string
    {
        return self::CARPETA.'/'.$userId;
    }

    /** PDFs guardados por un usuario, del más reciente al más antiguo. */
    public function guardados(int $userId): Collection
    {
        $disco = Storage::disk('local');

        return collect($disco->files(self::carpetaDe($userId)))
            ->filter(fn ($ruta) => str_ends_with($ruta, '.pdf'))
            ->map(fn ($ruta) => [
                'nombre' => basename($ruta),
                'tamano' => $disco->size($ruta),
                'fecha' => $disco->lastModified($ruta),
            ])
            ->sortByDesc('fecha')
            ->values();
    }

    public static function dinero(float $valor): string
    {
        return number_format($valor, 2, ',', '.').' '.config('empresa.moneda', '€');
    }

    private function configurar(DomPdf $pdf, string $papel, string $orientacion, string $titulo): void
    {
        $papel = array_key_exists($papel, self::PAPELES) ? $papel : 'a4';
        $orientacion = array_key_exists($orientacion, self::ORIENTACIONES) ? $orientacion : 'portrait';

        $pdf->setPaper($papel, $orientacion)
            ->setOption([
                'defaultFont' => 'DejaVu Sans', // soporta tildes, ñ y el símbolo €
                'isRemoteEnabled' => false,     // no descargar recursos externos (más seguro y rápido)
                'isPhpEnabled' => false,        // nunca ejecutar PHP incrustado en el HTML
                'dpi' => 96,
                'isFontSubsettingEnabled' => true, // incrusta solo los glifos usados: PDFs mucho más ligeros
            ])
            ->addInfo([
                'Title' => $titulo,
                'Author' => config('empresa.nombre'),
                'Creator' => config('app.name'),
            ]);
    }

    /** Renderiza el documento y escribe "Página X de Y" en el pie de cada página. */
    private function numerarPaginas(DomPdf $pdf): DomPdf
    {
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $fuente = $dompdf->getFontMetrics()->getFont('DejaVu Sans');

        $canvas->page_text(
            $canvas->get_width() - 110,
            $canvas->get_height() - 28,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $fuente,
            8,
            [0.45, 0.45, 0.45]
        );

        return $pdf;
    }

    /**
     * El logo se incrusta en base64: no depende de rutas, chroot ni isRemoteEnabled
     * (así se evita el error «Image not found or type unknown»).
     */
    public function logoBase64(): ?string
    {
        $ruta = $this->rutaLogo();
        if (! $ruta) {
            return null;
        }

        $mime = mime_content_type($ruta) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($ruta));
    }

    /** Ruta absoluta del logo en uso: el subido desde el panel o el de public/img. */
    public function rutaLogo(): ?string
    {
        $disco = Storage::disk('local');
        foreach (['png', 'jpg'] as $ext) {
            if ($disco->exists(self::LOGO.'.'.$ext)) {
                return $disco->path(self::LOGO.'.'.$ext);
            }
        }

        $publico = config('empresa.logo');

        return $publico && is_file($publico) ? $publico : null;
    }
}

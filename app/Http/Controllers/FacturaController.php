<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\FacturaLinea;
use App\Services\GeneradorPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacturaController extends Controller
{
    public function __construct(private GeneradorPdf $generador) {}

    public function index(Request $request): View
    {
        $filtros = $this->filtros($request);

        $facturas = $request->user()->facturas()->with('cliente', 'lineas')
            ->filtrar($filtros)
            ->orderByDesc('fecha')
            ->orderByDesc('numero')
            ->paginate(15)
            ->withQueryString();

        return view('facturas.index', [
            'facturas' => $facturas,
            'filtros' => $filtros,
            'clientes' => $request->user()->clientes()->orderBy('nombre')->get(['id', 'nombre']),
            'guardados' => $this->generador->guardados($request->user()->id),
        ]);
    }

    public function create(Request $request): View
    {
        return view('facturas.create', [
            'clientes' => $request->user()->clientes()->orderBy('nombre')->get(['id', 'nombre']),
            'numero' => Factura::siguienteNumero(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'cliente_id' => ['required', Rule::exists('clientes', 'id')->where('user_id', $request->user()->id)],
            'fecha' => ['required', 'date'],
            'vencimiento' => ['nullable', 'date', 'after_or_equal:fecha'],
            'estado' => ['required', Rule::in(array_keys(Factura::ESTADOS))],
            'notas' => ['nullable', 'string', 'max:1000'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.descripcion' => ['required', 'string', 'max:255'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'lineas.*.precio' => ['required', 'numeric', 'min:0'],
            'lineas.*.iva' => ['required', Rule::in(FacturaLinea::TIPOS_IVA)],
        ], [
            'lineas.required' => 'Añade al menos una línea a la factura.',
            'lineas.*.descripcion.required' => 'Cada línea necesita una descripción.',
            'lineas.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
        ]);

        $factura = DB::transaction(function () use ($datos, $request) {
            $factura = Factura::create([
                ...collect($datos)->except('lineas')->all(),
                'user_id' => $request->user()->id,
                'numero' => Factura::siguienteNumero((int) date('Y', strtotime($datos['fecha']))),
            ]);
            $factura->lineas()->createMany($datos['lineas']);

            return $factura;
        });

        return redirect()->route('facturas.show', $factura)
            ->with('ok', "Factura {$factura->numero} creada correctamente.");
    }

    public function show(Factura $factura): View
    {
        $this->authorize('view', $factura);
        $factura->load('cliente', 'lineas');

        return view('facturas.show', [
            'factura' => $factura,
            'papeles' => GeneradorPdf::PAPELES,
            'orientaciones' => GeneradorPdf::ORIENTACIONES,
        ]);
    }

    /** ?modo=ver abre el PDF en el navegador (inline); ?modo=descargar fuerza la descarga. */
    public function pdf(Request $request, Factura $factura): Response
    {
        $this->authorize('download', $factura);

        $opciones = $request->validate([
            'modo' => ['nullable', Rule::in(['ver', 'descargar'])],
            'papel' => ['nullable', Rule::in(array_keys(GeneradorPdf::PAPELES))],
            'orientacion' => ['nullable', Rule::in(array_keys(GeneradorPdf::ORIENTACIONES))],
        ]);

        $pdf = $this->generador->factura($factura, $opciones['papel'] ?? 'a4', $opciones['orientacion'] ?? 'portrait');
        $archivo = $this->generador->nombreArchivo($factura);

        return ($opciones['modo'] ?? 'ver') === 'descargar'
            ? $pdf->download($archivo)
            : $pdf->stream($archivo);
    }

    /** Muestra la plantilla del PDF como HTML: muy útil para maquetar y depurar. */
    public function vistaPrevia(Factura $factura): View
    {
        $this->authorize('view', $factura);
        $factura->load('cliente', 'lineas');

        return view('pdf.factura', [
            'factura' => $factura,
            'empresa' => config('empresa'),
            'logo' => $this->generador->logoBase64(),
            'vistaPrevia' => true,
        ]);
    }

    public function guardar(Factura $factura): RedirectResponse
    {
        $this->authorize('download', $factura);
        $ruta = $this->generador->guardar($factura);

        return back()->with('ok', 'PDF guardado en storage/app/private/'.$ruta)
            ->with('guardado', basename($ruta));
    }

    public function descargarGuardado(Request $request, string $archivo): StreamedResponse
    {
        $ruta = $this->rutaGuardado($request, $archivo);

        return Storage::disk('local')->download($ruta);
    }

    public function eliminarGuardado(Request $request, string $archivo): RedirectResponse
    {
        Storage::disk('local')->delete($this->rutaGuardado($request, $archivo));

        return back()->with('ok', "Se eliminó {$archivo}.");
    }

    /** Reporte horizontal con todas las facturas que cumplen los filtros del listado. */
    public function reporte(Request $request): Response
    {
        $filtros = $this->filtros($request);

        $facturas = $request->user()->facturas()->with('cliente', 'lineas')
            ->filtrar($filtros)
            ->orderBy('fecha')
            ->orderBy('numero')
            ->get();

        return $this->generador->reporte($facturas, $filtros)
            ->stream('reporte-facturas-'.now()->format('Y-m-d').'.pdf');
    }

    private function filtros(Request $request): array
    {
        return $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(Factura::ESTADOS))],
            'cliente_id' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * Evita rutas del tipo ../../.env: solo se aceptan nombres de PDF existentes
     * y siempre dentro de la carpeta del usuario autenticado (facturas/{id}/).
     */
    private function rutaGuardado(Request $request, string $archivo): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.pdf$/', $archivo) === 1, 404);

        $ruta = GeneradorPdf::carpetaDe($request->user()->id).'/'.$archivo;
        abort_unless(Storage::disk('local')->exists($ruta), 404);

        return $ruta;
    }
}

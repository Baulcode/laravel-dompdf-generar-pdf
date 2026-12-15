{{-- CSS compatible con DomPDF: CSS 2.1 con tablas y floats (sin flexbox ni grid). --}}
<style>
    @page { margin: 125px 40px 70px 40px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #222; }
    header { position: fixed; top: -100px; left: 0; right: 0; height: 80px; }
    footer { position: fixed; bottom: -45px; left: 0; right: 0; height: 30px; border-top: 1px solid #ddd; padding-top: 6px; color: #777; font-size: 8px; }
    .cabecera td { vertical-align: top; }
    .logo { height: 54px; max-width: 220px; }   /* el tamaño del logo lo controla el CSS, no la imagen */
    .doc { margin-top: 4px; font-size: 10px; color: #222; }
    .empresa { text-align: right; font-size: 9px; line-height: 1.45; color: #555; }
    .empresa strong { font-size: 12px; color: #b02a37; }
    h1 { font-size: 20px; color: #b02a37; margin: 0 0 4px 0; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }      /* cabecera de tabla repetida en cada página */
    tr { page-break-inside: avoid; }
    .detalle th { background: #b02a37; color: #fff; padding: 6px; text-align: left; font-size: 9px; }
    .detalle td { padding: 6px; border-bottom: 1px solid #e5e5e5; }
    .detalle tr:nth-child(even) td { background: #f8f8f8; }
    .num, .detalle th.num { text-align: right; white-space: nowrap; }
    .caja { border: 1px solid #e5e5e5; padding: 8px 10px; }
    .etiqueta { color: #888; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; }
    .totales td { padding: 4px 6px; }
    .totales .total td { font-size: 13px; font-weight: bold; color: #b02a37; border-top: 2px solid #b02a37; }
    .sello { position: fixed; top: 38%; left: 12%; width: 76%; text-align: center; font-size: 90px; font-weight: bold;
             color: rgba(0, 0, 0, .07); transform: rotate(-30deg); }
    .estado { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 8px; text-transform: uppercase; color: #fff; }
    .estado-pendiente { background: #e0a800; }
    .estado-pagada { background: #198754; }
    .estado-anulada { background: #6c757d; }
    .salto { page-break-before: always; }
    .muted { color: #777; }
</style>

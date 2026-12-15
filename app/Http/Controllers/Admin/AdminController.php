<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Factura;
use App\Models\User;
use App\Services\GeneradorPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminController extends Controller
{
    /** Todas las facturas de todos los usuarios, con filtro por usuario. */
    public function index(Request $request, GeneradorPdf $generador): View
    {
        $userId = $request->integer('user_id') ?: null;

        return view('admin.index', [
            'facturas' => Factura::with('user', 'cliente', 'lineas')
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->orderByDesc('fecha')->orderByDesc('numero')
                ->paginate(20)->withQueryString(),
            'usuarios' => User::withCount('facturas')->orderBy('name')->get(),
            'userId' => $userId,
            'logo' => $generador->logoBase64(),
            'logoPropio' => $generador->rutaLogo() !== config('empresa.logo'),
        ]);
    }

    /** Sube el logo de la empresa: se usa en todos los PDF que se generen a partir de ahora. */
    public function logo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=80,min_height=30,max_width=2000,max_height=1000'],
        ], [
            'logo.dimensions' => 'El logo debe medir entre 80×30 y 2000×1000 píxeles.',
        ]);

        $disco = Storage::disk('local');
        $disco->delete([GeneradorPdf::LOGO.'.png', GeneradorPdf::LOGO.'.jpg']);

        $ext = $request->file('logo')->extension() === 'png' ? 'png' : 'jpg';
        $request->file('logo')->storeAs(dirname(GeneradorPdf::LOGO), basename(GeneradorPdf::LOGO).'.'.$ext, 'local');

        return back()->with('ok', 'Logo actualizado: aparecerá en los nuevos PDF.');
    }

    /** Vuelve al logo por defecto (public/img/logo.png). */
    public function borrarLogo(): RedirectResponse
    {
        Storage::disk('local')->delete([GeneradorPdf::LOGO.'.png', GeneradorPdf::LOGO.'.jpg']);

        return back()->with('ok', 'Se ha restaurado el logo por defecto.');
    }
}

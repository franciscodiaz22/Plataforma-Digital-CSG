<?php

namespace App\Http\Controllers;

use App\Models\GomaUsada;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class QrController extends Controller
{
    /** /qr/{codigo}: lo que abre el teléfono al escanear la etiqueta → ficha de la goma (HU-04). */
    public function ver(string $codigo): RedirectResponse
    {
        $goma = GomaUsada::where('codigo_qr', strtoupper($codigo))->first();

        abort_unless($goma, 404, "No hay ninguna goma usada con el código {$codigo}.");

        return redirect()->route('inventario.usadas.ver', $goma);
    }

    /** Etiqueta imprimible con el QR. */
    public function etiqueta(GomaUsada $gomaUsada, QrService $qr): Response
    {
        $gomaUsada->load('medida');

        return response()->view('inventario.etiqueta', [
            'goma' => $gomaUsada,
            'svg' => $qr->svg($gomaUsada->codigo_qr),
        ]);
    }
}

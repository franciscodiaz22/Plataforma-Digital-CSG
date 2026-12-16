<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** POST /ventas/{venta}/anular · solo gerencia. */
class AnularVentaController extends Controller
{
    public function __invoke(Request $request, Venta $venta, VentaService $ventas): RedirectResponse
    {
        $this->authorize('anular', $venta);

        try {
            $ventas->anular($venta, $request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', "La venta #{$venta->id} quedó anulada. Los productos volvieron al inventario.");
    }
}

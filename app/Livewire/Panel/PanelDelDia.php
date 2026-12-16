<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoCotizacion;
use App\Enums\EstadoCuentaPorCobrar;
use App\Enums\EstadoEcf;
use App\Enums\EstadoGomaUsada;
use App\Enums\EstadoVenta;
use App\Enums\Rol;
use App\Models\ComprobanteEcf;
use App\Models\Cotizacion;
use App\Models\CuentaPorCobrar;
use App\Models\GomaUsada;
use App\Models\Producto;
use App\Models\Venta;
use Livewire\Attributes\Title;
use Livewire\Component;

/** P02 · Panel del día según el rol (HU-12). */
#[Title('Panel del día')]
class PanelDelDia extends Component
{
    public function render()
    {
        $u = auth()->user();
        $ve = fn (Rol ...$roles) => $u->esGerencia() || $u->tieneRol(...$roles);
        $datos = ['u' => $u, 've' => $ve];

        if ($ve(Rol::CAJERO)) {
            $ventasHoy = Venta::query()->conTotal()
                ->with('cliente', 'comprobanteEcf')
                ->whereDate('fecha', today())
                ->where('estado', '!=', EstadoVenta::ANULADA)
                ->when(! $u->esGerencia(), fn ($q) => $q->where('cajero_id', $u->id))
                ->latest('fecha')
                ->get();
            $datos['ventasHoy'] = $ventasHoy;
            $datos['totalHoy'] = (float) $ventasHoy->sum('total');
            $datos['cobradoHoy'] = (float) $ventasHoy->sum('pagado');
            $datos['ecfPendientes'] = ComprobanteEcf::whereIn('estado', [EstadoEcf::PENDIENTE, EstadoEcf::RECHAZADO])->count();
            $datos['ventasAbiertas'] = Venta::where('estado', EstadoVenta::ABIERTA)->whereDoesntHave('cuentaPorCobrar')->count();
            $datos['cxcVencidas'] = CuentaPorCobrar::where('estado', EstadoCuentaPorCobrar::PENDIENTE)->whereDate('vence', '<', today())->count();
        }

        if ($ve(Rol::VENDEDOR, Rol::CAJERO)) {
            $datos['cotizaciones'] = Cotizacion::with('cliente', 'detalles')
                ->where('estado', EstadoCotizacion::ABIERTA)
                ->when($u->tieneRol(Rol::VENDEDOR), fn ($q) => $q->where('vendedor_id', $u->id))
                ->latest('fecha')->limit(10)->get();
        }

        if ($ve(Rol::ALMACEN)) {
            $datos['bajoMinimo'] = Producto::bajoMinimo()->with('medida')->orderBy('existencia')->get();
            $datos['usadasDisponibles'] = GomaUsada::where('estado', EstadoGomaUsada::DISPONIBLE)->count();
        }

        if ($u->tieneRol(Rol::TECNICO)) {
            $datos['trabajos'] = Venta::with('vehiculo.tipoVehiculo', 'cliente', 'detalles.servicio', 'detalles.producto', 'detalles.gomaUsada.medida')
                ->where('tecnico_id', $u->id)
                ->where('estado', '!=', EstadoVenta::ANULADA)
                ->whereDate('fecha', '>=', today()->subDays(7))
                ->latest('fecha')->get();
        }

        return view('livewire.panel.panel-del-dia', $datos);
    }
}

<?php

namespace App\Livewire\Cotizaciones;

use App\Enums\EstadoCotizacion;
use App\Models\Cotizacion;
use Livewire\Component;

/** Detalle de una cotización; el cajero la convierte en venta (HU-06). */
class VerCotizacion extends Component
{
    public Cotizacion $cotizacion;

    public function mount(Cotizacion $cotizacion): void
    {
        $this->authorize('view', $cotizacion);
        $this->cotizacion = $cotizacion;
    }

    public function render()
    {
        $c = $this->cotizacion->load('cliente.planFlota', 'vendedor', 'detalles.producto', 'detalles.gomaUsada.medida', 'detalles.servicio', 'venta');

        return view('livewire.cotizaciones.ver-cotizacion', [
            'puedeConvertir' => $c->estado === EstadoCotizacion::ABIERTA && auth()->user()->can('convertir', $c),
            'pct' => $c->cliente?->descuentoFlota() ?? 0,
        ])->title("Cotización #{$c->id}");
    }
}

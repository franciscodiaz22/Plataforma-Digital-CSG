<?php

namespace App\Livewire\Ventas;

use App\Enums\CondicionVenta;
use App\Enums\EstadoVenta;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Ventas')]
class ListaVentas extends Component
{
    use WithPagination;

    #[Url] public string $desde = '';
    #[Url] public string $hasta = '';
    #[Url] public string $estado = '';
    #[Url] public string $condicion = '';
    #[Url] public string $buscar = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Venta::class);
        $this->desde = $this->desde ?: today()->subDays(30)->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $base = Venta::query()
            ->when($this->desde, fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha', '<=', $this->hasta))
            ->when($this->estado, fn ($q) => $q->where('estado', $this->estado))
            ->when($this->condicion, fn ($q) => $q->where('condicion', $this->condicion))
            ->when(trim($this->buscar) !== '', function ($q) {
                $t = trim($this->buscar);
                $q->where(fn ($w) => $w->where('venta.id', ltrim($t, '#'))->orWhereHas('cliente', fn ($c) => $c->buscar($t)));
            });

        $totalFiltrado = (float) DB::table('v_venta_total')
            ->whereIn('venta_id', (clone $base)->where('estado', '!=', EstadoVenta::ANULADA)->select('venta.id'))
            ->sum('total');

        return view('livewire.ventas.lista-ventas', [
            'ventas' => (clone $base)->select('venta.*')->conTotal()->with('cliente', 'comprobanteEcf', 'cajero')->latest('fecha')->paginate(20),
            'totalFiltrado' => $totalFiltrado,
            'estados' => EstadoVenta::opciones(),
            'condiciones' => CondicionVenta::opciones(),
        ]);
    }
}

<?php

namespace App\Livewire\Inventario;

use App\Enums\TipoMovimiento;
use App\Models\MovimientoInventario;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Historial de entradas, salidas y ajustes de inventario. */
#[Title('Movimientos de inventario')]
class HistorialMovimientos extends Component
{
    use WithPagination;

    #[Url] public string $tipo = '';
    #[Url] public string $desde = '';
    #[Url] public string $hasta = '';
    #[Url] public string $texto = '';

    public function updating($campo): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $texto = trim($this->texto);
        $movimientos = MovimientoInventario::query()
            ->with('producto', 'gomaUsada.medida', 'usuario')
            ->when($this->tipo, fn ($q) => $q->where('tipo', $this->tipo))
            ->when($this->desde, fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha', '<=', $this->hasta))
            ->when($texto !== '', fn ($q) => $q->where(function (Builder $w) use ($texto) {
                $w->where('nota', 'like', "%{$texto}%")
                    ->orWhereHas('producto', fn ($p) => $p->where('descripcion', 'like', "%{$texto}%")->orWhere('marca', 'like', "%{$texto}%"))
                    ->orWhereHas('gomaUsada', fn ($g) => $g->where('codigo_qr', 'like', "%{$texto}%")->orWhere('marca', 'like', "%{$texto}%"));
            }))
            ->latest('fecha')->latest('id')
            ->paginate(25);

        return view('livewire.inventario.historial-movimientos', [
            'movimientos' => $movimientos,
            'tipos' => TipoMovimiento::opciones(),
        ]);
    }
}

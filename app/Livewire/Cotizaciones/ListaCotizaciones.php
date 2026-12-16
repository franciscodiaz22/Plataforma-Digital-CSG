<?php

namespace App\Livewire\Cotizaciones;

use App\Enums\EstadoCotizacion;
use App\Enums\Rol;
use App\Models\Cotizacion;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Cotizaciones')]
class ListaCotizaciones extends Component
{
    use WithPagination;

    #[Url] public string $estado = 'ABIERTA';
    #[Url] public string $buscar = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Cotizacion::class);
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $u = auth()->user();

        return view('livewire.cotizaciones.lista-cotizaciones', [
            'cotizaciones' => Cotizacion::with('cliente', 'vendedor', 'detalles')
                ->when($u->tieneRol(Rol::VENDEDOR), fn ($q) => $q->where('vendedor_id', $u->id))
                ->when($this->estado, fn ($q) => $q->where('estado', $this->estado))
                ->when(trim($this->buscar) !== '', fn ($q) => $q->whereHas('cliente', fn ($c) => $c->buscar($this->buscar)))
                ->latest('fecha')->paginate(20),
            'estados' => EstadoCotizacion::opciones(),
        ]);
    }
}

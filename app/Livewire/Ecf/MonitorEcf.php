<?php

namespace App\Livewire\Ecf;

use App\Enums\EstadoEcf;
use App\Enums\EstadoVenta;
use App\Livewire\Concerns\ConAvisos;
use App\Models\ComprobanteEcf;
use App\Models\Venta;
use App\Services\Ecf\EcfService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** M7 · Monitor de e-CF: pendientes, rechazados, reintentos y ventas sin comprobante (HU-08). */
#[Title('Facturación electrónica')]
class MonitorEcf extends Component
{
    use ConAvisos, WithPagination;

    #[Url] public string $estado = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Venta::class);
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function reintentar(int $id, EcfService $ecf): void
    {
        $c = ComprobanteEcf::with('venta')->findOrFail($id);
        $this->authorize('emitirEcf', $c->venta);
        if ($this->intentar(fn () => $ecf->reintentar($c))) {
            $this->exito("e-CF {$c->encf} enviado otra vez a la cola.");
        }
    }

    public function reencolarTodos(EcfService $ecf): void
    {
        $this->authorize('viewAny', Venta::class);
        $this->exito("{$ecf->reencolarPendientes()} e-CF enviados a la cola.");
    }

    public function emitir(int $ventaId, string $tipo, EcfService $ecf): void
    {
        $venta = Venta::findOrFail($ventaId);
        $this->authorize('emitirEcf', $venta);
        if ($this->intentar(fn () => $ecf->emitir($venta, $tipo))) {
            $this->exito("e-CF de la venta #{$venta->id} en cola.");
        }
    }

    public function render()
    {
        $minutos = (int) config('csg.ecf.minutos_contingencia', 15);
        $atascados = ComprobanteEcf::where('estado', EstadoEcf::PENDIENTE)
            ->where('intentos', '>', 0)
            ->count();

        return view('livewire.ecf.monitor-ecf', [
            'comprobantes' => ComprobanteEcf::with('venta.cliente')
                ->when($this->estado, fn ($q) => $q->where('estado', $this->estado))
                ->orderByRaw("FIELD(estado, 'RECHAZADO', 'PENDIENTE', 'ENVIADO', 'ACEPTADO')")
                ->latest('id')->paginate(20),
            'conteo' => ComprobanteEcf::selectRaw('estado, COUNT(*) n')->groupBy('estado')->pluck('n', 'estado'),
            'sinEcf' => Venta::with('cliente')
                ->whereDoesntHave('comprobanteEcf')
                ->where('estado', '!=', EstadoVenta::ANULADA)
                ->where(fn ($q) => $q->where('estado', EstadoVenta::PAGADA)->orWhereHas('cuentaPorCobrar'))
                ->latest('fecha')->get(),
            'contingencia' => $atascados > 0 || config('csg.ecf.simular_fallo'),
            'atascados' => $atascados,
            'estados' => EstadoEcf::opciones(),
        ]);
    }
}

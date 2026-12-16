<?php

namespace App\Livewire\Credito;

use App\Enums\EstadoCuentaPorCobrar;
use App\Enums\MetodoPago;
use App\Livewire\Concerns\ConAvisos;
use App\Models\CuentaPorCobrar;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** M8 · Crédito de flota: cuánto debe cada cliente y registro de abonos (HU-10). */
#[Title('Cuentas por cobrar')]
class CuentasPorCobrar extends Component
{
    use ConAvisos, WithPagination;

    #[Url] public string $estado = 'PENDIENTE';
    #[Url] public string $buscar = '';
    #[Url] public bool $soloVencidas = false;

    public ?int $abonando = null;
    public string $metodo = 'TRANSFERENCIA';
    public $monto = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Venta::class);
    }

    public function updating($campo): void
    {
        if (in_array($campo, ['estado', 'buscar', 'soloVencidas'], true)) {
            $this->resetPage();
        }
    }

    public function abrirAbono(int $id): void
    {
        $cuenta = CuentaPorCobrar::with('venta')->findOrFail($id);
        $this->abonando = $id;
        $this->monto = $cuenta->saldo();
    }

    public function registrarAbono(VentaService $ventas): void
    {
        $cuenta = CuentaPorCobrar::with('venta')->findOrFail($this->abonando);
        $this->authorize('cobrar', $cuenta->venta);
        $this->validate([
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'monto' => ['required', 'numeric', 'gt:0'],
        ]);

        if ($this->intentar(fn () => $ventas->registrarPago($cuenta->venta, $this->metodo, (float) $this->monto))) {
            $cuenta->refresh();
            $this->exito($cuenta->estado === EstadoCuentaPorCobrar::SALDADA ? "Cuenta de la venta #{$cuenta->venta_id} saldada." : 'Abono registrado.');
            $this->reset('abonando', 'monto');
        }
    }

    public function render()
    {
        $consulta = CuentaPorCobrar::query()
            ->with('cliente', 'venta')
            ->when($this->estado, fn ($q) => $q->where('estado', $this->estado))
            ->when($this->soloVencidas, fn ($q) => $q->where('estado', EstadoCuentaPorCobrar::PENDIENTE)->whereDate('vence', '<', today()))
            ->when(trim($this->buscar) !== '', fn ($q) => $q->whereHas('cliente', fn ($c) => $c->buscar($this->buscar)));

        $pendientes = CuentaPorCobrar::with('venta')->where('estado', EstadoCuentaPorCobrar::PENDIENTE)->get();

        return view('livewire.credito.cuentas-por-cobrar', [
            'cuentas' => $consulta->orderBy('vence')->paginate(20),
            'totalPorCobrar' => $pendientes->sum(fn ($c) => $c->saldo()),
            'totalVencido' => $pendientes->filter->estaVencida()->sum(fn ($c) => $c->saldo()),
            'estados' => EstadoCuentaPorCobrar::opciones(),
        ]);
    }
}

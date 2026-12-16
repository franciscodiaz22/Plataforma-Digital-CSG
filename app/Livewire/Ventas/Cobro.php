<?php

namespace App\Livewire\Ventas;

use App\Enums\CondicionVenta;
use App\Enums\EstadoEcf;
use App\Enums\EstadoVenta;
use App\Enums\MetodoPago;
use App\Enums\TipoEcf;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Venta;
use App\Services\Ecf\EcfService;
use App\Services\VentaService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** P07 · Cobro con varios métodos, contado o crédito, y emisión del e-CF (HU-06, HU-08, HU-10). */
class Cobro extends Component
{
    use ConAvisos;

    public Venta $venta;

    public string $metodo = 'EFECTIVO';

    public $monto = '';

    public string $tipo_ecf = 'E32';

    public ?float $devuelta = null;

    public function mount(Venta $venta): void
    {
        $this->authorize('cobrar', $venta);
        $this->venta = $venta;
        $this->tipo_ecf = $venta->cliente?->rnc_cedula ? TipoEcf::E31->value : TipoEcf::E32->value;
        $this->monto = $venta->estado === EstadoVenta::ABIERTA ? $venta->saldo() : '';
    }

    public function registrarPago(VentaService $ventas, EcfService $ecf): void
    {
        $this->authorize('cobrar', $this->venta);
        $this->validate([
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'monto' => ['required', 'numeric', 'gt:0'],
        ]);

        $saldo = $this->venta->saldo();
        $monto = round((float) $this->monto, 2);
        $this->devuelta = null;

        // En efectivo se acepta más de lo debido: se registra el saldo y se calcula la devuelta.
        if ($this->metodo === MetodoPago::EFECTIVO->value && $monto > $saldo) {
            $this->devuelta = round($monto - $saldo, 2);
            $monto = $saldo;
        }

        if (! $this->intentar(fn () => $ventas->registrarPago($this->venta, $this->metodo, $monto))) {
            $this->devuelta = null;

            return;
        }

        $this->venta->refresh();
        $this->exito('Pago registrado.');

        if ($this->venta->estado === EstadoVenta::PAGADA) {
            $this->emitirSiFalta($ecf);
        }
        $this->monto = $this->venta->estado === EstadoVenta::ABIERTA ? $this->venta->saldo() : '';
    }

    /** Venta a crédito: lo que falta pasa a cuenta por cobrar (regla 17). */
    public function enviarACredito(VentaService $ventas, EcfService $ecf): void
    {
        $this->authorize('cobrar', $this->venta);
        $cuenta = null;
        if ($this->intentar(function () use ($ventas, &$cuenta) {
            $cuenta = $ventas->cerrarACredito($this->venta);
        })) {
            $this->venta->refresh();
            $this->exito($cuenta ? 'Saldo enviado a cuentas por cobrar. Vence el '.$cuenta->vence->format('d/m/Y').'.' : 'La venta quedó pagada.');
            $this->emitirSiFalta($ecf);
            $this->monto = '';
        }
    }

    public function emitirEcf(EcfService $ecf): void
    {
        $this->authorize('emitirEcf', $this->venta);
        $this->emitirSiFalta($ecf);
    }

    private function emitirSiFalta(EcfService $ecf): void
    {
        if ($this->venta->comprobanteEcf()->exists()) {
            return;
        }
        if ($this->intentar(fn () => $ecf->emitir($this->venta, $this->tipo_ecf))) {
            $this->exito('e-CF en cola de envío.');
        }
    }

    public function render()
    {
        $v = $this->venta->load('cliente.planFlota', 'vehiculo.tipoVehiculo', 'detalles.producto', 'detalles.gomaUsada.medida', 'detalles.servicio', 'pagos', 'comprobanteEcf', 'cuentaPorCobrar', 'cajero', 'tecnico');
        $total = $v->total();
        $pagado = $v->pagado();
        $ecf = $v->comprobanteEcf;

        return view('livewire.ventas.cobro', [
            'total' => $total,
            'pagado' => $pagado,
            'saldo' => max(0, round($total - $pagado, 2)),
            'ecf' => $ecf,
            'esperandoEcf' => $ecf && in_array($ecf->estado, [EstadoEcf::PENDIENTE, EstadoEcf::ENVIADO], true),
            'puedeCredito' => $v->condicion === CondicionVenta::CREDITO && $v->estado === EstadoVenta::ABIERTA && ! $v->cuentaPorCobrar,
            'abierta' => $v->estado === EstadoVenta::ABIERTA,
        ])->title("Cobro de la venta #{$v->id}");
    }
}

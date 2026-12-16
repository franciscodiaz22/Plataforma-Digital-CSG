<?php

namespace App\Livewire\Clientes;

use App\Enums\Rol;
use App\Enums\TipoCliente;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Cliente;
use App\Models\PlanFlota;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use App\Services\CreditoService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** P08 · Ficha del cliente con vehículos, plan de flota (HU-09) y saldo (HU-10). */
class FichaCliente extends Component
{
    use ConAvisos;

    public Cliente $cliente;

    // Datos del cliente
    public string $tipo = 'PERSONA';
    public string $nombre = '';
    public string $rnc_cedula = '';
    public string $telefono = '';
    public string $email = '';

    // Vehículo nuevo
    public string $placa = '';
    public $tipo_vehiculo_id = '';
    public string $marca = '';
    public string $modelo = '';

    // Plan de flota
    public $descuento_pct = 0;
    public $limite_credito = 0;
    public $dias_credito = 30;
    public string $fecha_inicio = '';
    public bool $plan_activo = true;

    public function mount(Cliente $cliente): void
    {
        $this->authorize('view', $cliente);
        $this->cliente = $cliente;
        $this->cargar();
    }

    private function cargar(): void
    {
        $c = $this->cliente->fresh('planFlota');
        $this->cliente = $c;
        $this->tipo = $c->tipo->value;
        $this->nombre = $c->nombre;
        $this->rnc_cedula = (string) $c->rnc_cedula;
        $this->telefono = $c->telefono;
        $this->email = (string) $c->email;

        $plan = $c->planFlota;
        $this->descuento_pct = $plan ? (float) $plan->descuento_pct : 0;
        $this->limite_credito = $plan ? (float) $plan->limite_credito : 0;
        $this->dias_credito = $plan?->dias_credito ?? 30;
        $this->fecha_inicio = $plan?->fecha_inicio?->toDateString() ?? today()->toDateString();
        $this->plan_activo = $plan?->activo ?? true;
    }

    public function guardarDatos(): void
    {
        $this->authorize('update', $this->cliente);
        $datos = $this->validate([
            'tipo' => ['required', Rule::enum(TipoCliente::class)],
            'nombre' => ['required', 'string', 'max:120'],
            'rnc_cedula' => ['nullable', 'string', 'max:15', 'regex:/^[0-9-]+$/', Rule::unique('cliente', 'rnc_cedula')->ignore($this->cliente->id)],
            'telefono' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
        ], [], ['rnc_cedula' => 'RNC o cédula']);
        $datos['rnc_cedula'] = $datos['rnc_cedula'] ? preg_replace('/\D/', '', $datos['rnc_cedula']) : null;
        $datos['email'] = $datos['email'] ?: null;

        $this->cliente->update($datos);
        $this->cargar();
        $this->exito('Datos del cliente guardados.');
    }

    public function agregarVehiculo(): void
    {
        $this->authorize('update', $this->cliente);
        $this->placa = strtoupper(preg_replace('/\s+/', '', $this->placa));
        $this->validate([
            'placa' => ['required', 'string', 'max:10', 'unique:vehiculo,placa'],
            'tipo_vehiculo_id' => ['required', 'exists:tipo_vehiculo,id'],
            'marca' => ['nullable', 'string', 'max:40'],
            'modelo' => ['nullable', 'string', 'max:40'],
        ], [], ['tipo_vehiculo_id' => 'tipo de vehículo']);

        $this->cliente->vehiculos()->create([
            'placa' => $this->placa,
            'tipo_vehiculo_id' => $this->tipo_vehiculo_id,
            'marca' => $this->marca ?: null,
            'modelo' => $this->modelo ?: null,
        ]);
        $this->reset('placa', 'tipo_vehiculo_id', 'marca', 'modelo');
        $this->exito('Vehículo agregado.');
    }

    public function quitarVehiculo(int $id): void
    {
        $this->authorize('update', $this->cliente);
        $vehiculo = $this->cliente->vehiculos()->findOrFail($id);
        if ($vehiculo->ventas()->exists()) {
            $this->error('Ese vehículo tiene ventas registradas: no se puede quitar.');

            return;
        }
        $vehiculo->delete();
        $this->exito('Vehículo quitado.');
    }

    /** HU-09: inscribir o modificar el plan de flota. Solo gerencia. */
    public function guardarPlan(): void
    {
        $plan = $this->cliente->planFlota;
        $plan ? $this->authorize('update', $plan) : $this->authorize('create', PlanFlota::class);

        $datos = $this->validate([
            'descuento_pct' => ['required', 'numeric', 'between:0,30'],
            'limite_credito' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'dias_credito' => ['required', 'integer', 'min:0', 'max:365'],
            'fecha_inicio' => ['required', 'date'],
            'plan_activo' => ['boolean'],
        ], [], ['descuento_pct' => 'descuento', 'limite_credito' => 'límite de crédito', 'dias_credito' => 'días de crédito']);

        PlanFlota::updateOrCreate(['cliente_id' => $this->cliente->id], [
            'descuento_pct' => $datos['descuento_pct'],
            'limite_credito' => $datos['limite_credito'],
            'dias_credito' => $datos['dias_credito'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'activo' => $this->plan_activo,
        ]);
        $this->cargar();
        $this->exito('Plan de flota guardado.');
    }

    /** Regla 24 (Ley 172-13): anonimizar datos personales. Ventas y e-CF se conservan. */
    public function anonimizar(): void
    {
        $this->authorize('anonimizar', $this->cliente);
        $this->cliente->update([
            'nombre' => "Cliente anonimizado #{$this->cliente->id}",
            'rnc_cedula' => null,
            'telefono' => '000-000-0000',
            'email' => null,
        ]);
        $this->cargar();
        $this->exito('Datos personales anonimizados. Las ventas y los e-CF se conservan.');
    }

    public function render(CreditoService $credito)
    {
        $u = auth()->user();
        $c = $this->cliente;

        return view('livewire.clientes.ficha-cliente', [
            'vehiculos' => $c->vehiculos()->with('tipoVehiculo')->get(),
            'tipos' => TipoVehiculo::orderBy('id')->get(),
            'saldo' => $c->saldoPendiente(),
            'disponible' => $credito->disponible($c),
            'cuentas' => $c->cuentasPorCobrar()->with('venta')->latest('vence')->get(),
            'ventas' => $c->ventas()->conTotal()->with('comprobanteEcf')->latest('fecha')->limit(15)->get(),
            'editable' => $u->can('update', $c),
            'gerencia' => $u->esGerencia(),
            'puedeVender' => $u->esGerencia() || $u->tieneRol(Rol::CAJERO),
            'puedeCotizar' => $u->esGerencia() || $u->tieneRol(Rol::VENDEDOR),
        ])->title($c->nombre);
    }
}

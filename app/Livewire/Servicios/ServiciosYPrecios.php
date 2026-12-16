<?php

namespace App\Livewire\Servicios;

use App\Livewire\Concerns\ConAvisos;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/** P09 · Matriz servicio × tipo de vehículo (HU-11). Solo gerencia. */
#[Title('Servicios y precios')]
class ServiciosYPrecios extends Component
{
    use ConAvisos;

    /** @var array<int, array<int, string>> [servicio_id][tipo_vehiculo_id] => precio */
    public array $precios = [];

    public string $nuevoServicio = '';

    public string $nuevoTipo = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Servicio::class);
        $this->cargar();
    }

    private function cargar(): void
    {
        $actuales = DB::table('precio_servicio')->get()->groupBy('servicio_id');
        $tipos = TipoVehiculo::pluck('id');

        $this->precios = [];
        foreach (Servicio::pluck('id') as $s) {
            foreach ($tipos as $t) {
                $p = $actuales->get($s)?->firstWhere('tipo_vehiculo_id', $t)?->precio;
                $this->precios[$s][$t] = $p === null ? '' : (string) (float) $p;
            }
        }
    }

    public function guardar(): void
    {
        $this->authorize('viewAny', Servicio::class);
        $this->validate(['precios.*.*' => ['nullable', 'numeric', 'min:0', 'max:99999999']], [], ['precios.*.*' => 'precio']);

        DB::transaction(function () {
            foreach ($this->precios as $servicioId => $fila) {
                foreach ($fila as $tipoId => $precio) {
                    $llave = ['servicio_id' => $servicioId, 'tipo_vehiculo_id' => $tipoId];
                    if ($precio === '' || $precio === null) {
                        DB::table('precio_servicio')->where($llave)->delete();
                    } else {
                        DB::table('precio_servicio')->updateOrInsert($llave, ['precio' => $precio]);
                    }
                }
            }
        });

        $this->cargar();
        $this->exito('Precios guardados.');
    }

    public function agregarServicio(): void
    {
        $this->authorize('viewAny', Servicio::class);
        $this->validate(['nuevoServicio' => ['required', 'string', 'max:60', 'unique:servicio,nombre']], [], ['nuevoServicio' => 'servicio']);
        Servicio::create(['nombre' => trim($this->nuevoServicio), 'activo' => true]);
        $this->reset('nuevoServicio');
        $this->cargar();
        $this->exito('Servicio agregado. Ponle precio por tipo de vehículo.');
    }

    public function agregarTipo(): void
    {
        $this->authorize('viewAny', Servicio::class);
        $this->validate(['nuevoTipo' => ['required', 'string', 'max:30', 'unique:tipo_vehiculo,nombre']], [], ['nuevoTipo' => 'tipo de vehículo']);
        TipoVehiculo::create(['nombre' => trim($this->nuevoTipo)]);
        $this->reset('nuevoTipo');
        $this->cargar();
        $this->exito('Tipo de vehículo agregado.');
    }

    public function alternar(int $servicioId): void
    {
        $this->authorize('viewAny', Servicio::class);
        $s = Servicio::findOrFail($servicioId);
        $s->update(['activo' => ! $s->activo]);
    }

    public function render()
    {
        return view('livewire.servicios.servicios-y-precios', [
            'servicios' => Servicio::orderBy('nombre')->get(),
            'tipos' => TipoVehiculo::orderBy('id')->get(),
        ]);
    }
}

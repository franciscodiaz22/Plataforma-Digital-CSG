<?php

namespace App\Livewire\Ventas;

use App\Enums\CondicionVenta;
use App\Enums\EstadoCotizacion;
use App\Enums\EstadoGomaUsada;
use App\Enums\Rol;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\GomaUsada;
use App\Models\PrecioServicio;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Usuario;
use App\Models\Vehiculo;
use App\Models\Venta;
use App\Services\CotizacionService;
use App\Services\CreditoService;
use App\Services\PrecioService;
use App\Services\VentaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * P06 · Cotización y venta en el mostrador (HU-05, HU-06).
 * Modo «cotizacion» en /cotizaciones/nueva (vendedor) y modo «venta» en /ventas/nueva (cajero).
 */
class Mostrador extends Component
{
    use ConAvisos;

    public string $modo = 'venta';

    public ?int $cliente_id = null;
    public string $buscarCliente = '';
    public $vehiculo_id = '';
    public $tipo_vehiculo_id = '';
    public ?int $cotizacion_id = null;
    public $tecnico_id = '';
    public string $condicion = 'CONTADO';
    public string $vence = '';

    /** @var array<int, array{tipo: string, id: int, descripcion: string, cantidad: int, precio_unitario: float, existencia: ?int}> */
    public array $lineas = [];

    public string $buscarArticulo = '';
    public string $pestana = 'productos';

    public function mount(): void
    {
        $this->modo = request()->routeIs('cotizaciones.*') ? 'cotizacion' : 'venta';
        $this->authorize('create', $this->modo === 'venta' ? Venta::class : Cotizacion::class);

        $this->vence = today()->addDays((int) config('csg.cotizacion.dias_vigencia', 7))->toDateString();
        $this->tipo_vehiculo_id = TipoVehiculo::where('nombre', 'Carro')->value('id') ?? '';

        if ($id = request()->integer('cotizacion')) {
            $this->cargarCotizacion($id);
        }
        if ($id = request()->integer('cliente')) {
            $this->seleccionarCliente($id);
        }
        if ($id = request()->integer('usada')) {
            $this->pestana = 'usadas';
            $this->agregarUsada($id);
        }
    }

    // ------------------------------------------------------------ Cliente y vehículo

    public function seleccionarCliente(int $id): void
    {
        $cliente = Cliente::with('vehiculos')->findOrFail($id);
        $this->cliente_id = $cliente->id;
        $this->buscarCliente = '';
        $this->vehiculo_id = $cliente->vehiculos->count() === 1 ? $cliente->vehiculos->first()->id : '';
        $this->aplicarVehiculo();
    }

    public function quitarCliente(): void
    {
        $this->cliente_id = null;
        $this->vehiculo_id = '';
        $this->condicion = CondicionVenta::CONTADO->value;
    }

    /** Al cambiar de pestaña la búsqueda anterior ya no aplica («205/55» no es un servicio). */
    public function updatedPestana(): void
    {
        $this->buscarArticulo = '';
    }

    public function updatedVehiculoId(): void
    {
        $this->aplicarVehiculo();
    }

    public function updatedTipoVehiculoId(): void
    {
        $this->recalcularServicios();
    }

    private function aplicarVehiculo(): void
    {
        if ($this->vehiculo_id && $v = Vehiculo::find($this->vehiculo_id)) {
            $this->tipo_vehiculo_id = $v->tipo_vehiculo_id;
        }
        $this->recalcularServicios();
    }

    /** El precio del servicio depende del tipo de vehículo (regla 10). */
    private function recalcularServicios(): void
    {
        $precios = app(PrecioService::class);
        foreach ($this->lineas as $i => $l) {
            if ($l['tipo'] !== 'servicio' || $this->cotizacion_id) {
                continue;
            }
            $precio = $precios->precioServicio($l['id'], (int) $this->tipo_vehiculo_id ?: null);
            if ($precio === null) {
                $this->error("«{$l['descripcion']}» no tiene precio para este tipo de vehículo: se quitó de la lista.");
                unset($this->lineas[$i]);
            } else {
                $this->lineas[$i]['precio_unitario'] = $precio;
            }
        }
        $this->lineas = array_values($this->lineas);
    }

    // ------------------------------------------------------------ Líneas

    public function agregarProducto(int $id): void
    {
        $p = Producto::where('activo', true)->findOrFail($id);
        foreach ($this->lineas as $i => $l) {
            if ($l['tipo'] === 'producto' && $l['id'] === $p->id) {
                $this->lineas[$i]['cantidad']++;

                return;
            }
        }
        if ($this->modo === 'venta' && $p->existencia < 1) {
            $this->error("No hay existencia de «{$p->nombreCompleto()}».");

            return;
        }
        $this->lineas[] = [
            'tipo' => 'producto', 'id' => $p->id, 'descripcion' => $p->nombreCompleto().($p->medida_id ? '' : ''),
            'cantidad' => 1, 'precio_unitario' => (float) $p->precio, 'existencia' => $p->existencia,
        ];
    }

    public function agregarUsada(int $id): void
    {
        $g = GomaUsada::with('medida')->findOrFail($id);
        if (collect($this->lineas)->contains(fn ($l) => $l['tipo'] === 'usada' && $l['id'] === $g->id)) {
            return;
        }
        $reservadaParaEsta = $this->cotizacion_id && $g->estado === EstadoGomaUsada::RESERVADA
            && $g->detallesCotizacion()->where('cotizacion_id', $this->cotizacion_id)->exists();
        if ($g->estado !== EstadoGomaUsada::DISPONIBLE && ! $reservadaParaEsta) {
            $this->error("La goma {$g->codigo_qr} está {$g->estado->etiqueta()}.");

            return;
        }
        $this->lineas[] = [
            'tipo' => 'usada', 'id' => $g->id, 'descripcion' => $g->descripcion(),
            'cantidad' => 1, 'precio_unitario' => (float) $g->precio, 'existencia' => 1,
        ];
    }

    public function agregarServicio(int $id): void
    {
        $s = Servicio::where('activo', true)->findOrFail($id);
        $precio = app(PrecioService::class)->precioServicio($s->id, (int) $this->tipo_vehiculo_id ?: null);
        if ($precio === null) {
            $this->error("«{$s->nombre}» no tiene precio para este tipo de vehículo. Defínelo en Servicios y precios.");

            return;
        }
        foreach ($this->lineas as $i => $l) {
            if ($l['tipo'] === 'servicio' && $l['id'] === $s->id) {
                $this->lineas[$i]['cantidad']++;

                return;
            }
        }
        $this->lineas[] = [
            'tipo' => 'servicio', 'id' => $s->id, 'descripcion' => $s->nombre,
            'cantidad' => 1, 'precio_unitario' => $precio, 'existencia' => null,
        ];
    }

    public function quitarLinea(int $i): void
    {
        unset($this->lineas[$i]);
        $this->lineas = array_values($this->lineas);
    }

    public function updatedLineas(): void
    {
        foreach ($this->lineas as $i => $l) {
            $this->lineas[$i]['cantidad'] = $l['tipo'] === 'usada' ? 1 : max(1, (int) $l['cantidad']);
        }
    }

    // ------------------------------------------------------------ Cotización → venta

    public function cargarCotizacion(int $id): void
    {
        if ($this->modo !== 'venta') {
            return;
        }
        $c = Cotizacion::with('detalles.producto', 'detalles.gomaUsada.medida', 'detalles.servicio')->findOrFail($id);
        $this->authorize('convertir', $c);

        if ($c->estado !== EstadoCotizacion::ABIERTA) {
            $this->error("La cotización #{$c->id} está {$c->estado->etiqueta()}.");

            return;
        }

        $this->cotizacion_id = $c->id;
        $this->lineas = $c->detalles->map(fn ($d) => [
            'tipo' => $d->tipoLinea(),
            'id' => $d->producto_id ?? $d->goma_usada_id ?? $d->servicio_id,
            'descripcion' => $d->tipoLinea() === 'servicio' ? $d->servicio->nombre : $d->descripcion(),
            'cantidad' => $d->cantidad,
            'precio_unitario' => (float) $d->precio_unitario,
            'existencia' => $d->producto?->existencia,
        ])->all();

        if ($c->cliente_id) {
            $this->seleccionarCliente($c->cliente_id);
        }
    }

    public function soltarCotizacion(): void
    {
        $this->cotizacion_id = null;
        $this->lineas = [];
    }

    // ------------------------------------------------------------ Guardar

    public function guardarCotizacion(CotizacionService $cotizaciones)
    {
        $this->authorize('create', Cotizacion::class);
        $this->validate(['vence' => ['required', 'date', 'after_or_equal:today']], [], ['vence' => 'vencimiento']);

        $cotizacion = null;
        $ok = $this->intentar(function () use ($cotizaciones, &$cotizacion) {
            $cotizacion = $cotizaciones->crear([
                'cliente_id' => $this->cliente_id,
                'vence' => $this->vence,
                'lineas' => $this->lineas,
            ], auth()->user());
        });

        if ($ok) {
            $this->avisarAlRedirigir("Cotización #{$cotizacion->id} guardada.");

            return $this->redirectRoute('cotizaciones.ver', $cotizacion, navigate: true);
        }
    }

    public function cobrar(VentaService $ventas)
    {
        $this->authorize('create', Venta::class);
        $this->validate([
            'condicion' => ['required', Rule::enum(CondicionVenta::class)],
            'tecnico_id' => ['nullable', Rule::exists('usuario', 'id')->where('rol', Rol::TECNICO->value)],
        ], [], ['tecnico_id' => 'técnico']);

        $venta = null;
        $ok = $this->intentar(function () use ($ventas, &$venta) {
            $venta = $ventas->crear([
                'cliente_id' => $this->cliente_id,
                'vehiculo_id' => $this->vehiculo_id ?: null,
                'cotizacion_id' => $this->cotizacion_id,
                'tecnico_id' => $this->tecnico_id ?: null,
                'condicion' => $this->condicion,
                'lineas' => $this->lineas,
            ], auth()->user());
        });

        if ($ok) {
            $this->avisarAlRedirigir("Venta #{$venta->id} creada. Registra el cobro.");

            return $this->redirectRoute('ventas.cobro', $venta, navigate: true);
        }
    }

    // ------------------------------------------------------------ Vista

    /** Busca por texto o por medida escrita como «205/55R16» o «205 55 16». */
    private function filtrar(Builder $q, array $camposTexto, bool $conMedida = true): Builder
    {
        $t = trim($this->buscarArticulo);
        if ($t === '') {
            return $q;
        }
        preg_match_all('/\d+/', $t, $m);
        $nums = $m[0];

        return $q->where(function (Builder $w) use ($t, $nums, $camposTexto, $conMedida) {
            foreach ($camposTexto as $campo) {
                $w->orWhere($campo, 'like', "%{$t}%");
            }
            if ($conMedida && (count($nums) >= 2 || (count($nums) === 1 && strlen($nums[0]) === 3))) {
                $w->orWhereHas('medida', function (Builder $md) use ($nums) {
                    foreach (['ancho', 'perfil', 'rin'] as $i => $campo) {
                        if (isset($nums[$i])) {
                            $md->whereRaw("CAST({$campo} AS CHAR) LIKE ?", [$nums[$i].'%']);
                        }
                    }
                });
            }
        });
    }

    public function render(PrecioService $precios, CreditoService $credito)
    {
        $cliente = $this->cliente_id ? Cliente::with('vehiculos.tipoVehiculo', 'planFlota')->find($this->cliente_id) : null;
        $pct = $precios->porcentajeFlota($cliente);

        $calculadas = collect($this->lineas)->map(function ($l) use ($precios, $pct) {
            $bruto = round($l['cantidad'] * $l['precio_unitario'], 2);
            $descuento = $this->modo === 'venta' ? $precios->descuentoLinea($l['tipo'], (int) $l['cantidad'], (float) $l['precio_unitario'], $pct) : 0;

            return $l + ['bruto' => $bruto, 'descuento' => $descuento, 'subtotal' => $bruto - $descuento];
        });

        $articulos = match ($this->pestana) {
            'usadas' => $this->filtrar(GomaUsada::with('medida')->where('estado', EstadoGomaUsada::DISPONIBLE), ['marca', 'codigo_qr'])
                ->orderByDesc('vida_restante_pct')->limit(20)->get(),
            'servicios' => Servicio::where('activo', true)
                ->when(trim($this->buscarArticulo) !== '', fn ($q) => $q->where('nombre', 'like', '%'.trim($this->buscarArticulo).'%'))
                ->orderBy('nombre')->get(),
            default => $this->filtrar(Producto::with('medida')->where('activo', true), ['descripcion', 'marca'])
                ->orderBy('tipo')->orderBy('descripcion')->limit(20)->get(),
        };

        $preciosServicio = PrecioServicio::where('tipo_vehiculo_id', $this->tipo_vehiculo_id ?: 0)->pluck('precio', 'servicio_id');

        return view('livewire.ventas.mostrador', [
            'cliente' => $cliente,
            'pct' => $pct,
            'calculadas' => $calculadas,
            'bruto' => $calculadas->sum('bruto'),
            'descuento' => $calculadas->sum('descuento'),
            'total' => $calculadas->sum('subtotal'),
            'clientes' => mb_strlen(trim($this->buscarCliente)) >= 2 ? Cliente::buscar($this->buscarCliente)->limit(8)->get() : collect(),
            'articulos' => $articulos,
            'preciosServicio' => $preciosServicio,
            'tipos' => TipoVehiculo::orderBy('id')->get(),
            'tecnicos' => Usuario::where('rol', Rol::TECNICO)->where('activo', true)->orderBy('nombre')->get(),
            'cotizacionesAbiertas' => $this->modo === 'venta' && ! $this->cotizacion_id
                ? Cotizacion::with('cliente')->where('estado', EstadoCotizacion::ABIERTA)->latest('fecha')->limit(10)->get()
                : collect(),
            'puedeCredito' => $cliente && $credito->puedeComprarACredito($cliente),
            'creditoDisponible' => $cliente ? $credito->disponible($cliente) : 0,
        ])->title($this->modo === 'venta' ? 'Nueva venta' : 'Nueva cotización');
    }
}

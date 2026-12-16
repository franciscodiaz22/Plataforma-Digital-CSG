<?php

namespace App\Livewire\Inventario;

use App\Enums\TipoProducto;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Medida;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** P05 · Goma nueva o repuesto, con registro de entradas y ajustes (HU-03). */
class ProductoForm extends Component
{
    use ConAvisos;

    public ?Producto $producto = null;

    public string $tipo = 'GOMA_NUEVA';
    public string $descripcion = '';
    public string $marca = '';
    public $ancho = '';
    public $perfil = '';
    public $rin = '';
    public $costo = '';
    public $precio = '';
    public $existencia_minima = 0;
    public bool $publicado_portal = true;
    public bool $activo = true;
    public $existencia_inicial = 0;

    public $entrada_cantidad = '';
    public string $entrada_nota = '';
    public $ajuste_existencia = '';
    public string $ajuste_nota = '';

    public function mount(?Producto $producto = null): void
    {
        if ($producto?->exists) {
            $this->authorize('update', $producto);
            $this->producto = $producto->load('medida');
            $this->fill($producto->only('descripcion', 'costo', 'precio', 'existencia_minima', 'publicado_portal', 'activo'));
            $this->tipo = $producto->tipo->value;
            $this->marca = (string) $producto->marca;
            $this->ancho = $producto->medida?->ancho ?? '';
            $this->perfil = $producto->medida?->perfil ?? '';
            $this->rin = $producto->medida?->rin ?? '';
            $this->ajuste_existencia = $producto->existencia;
        } else {
            $this->authorize('create', Producto::class);
            $this->producto = null;
        }
    }

    /** Sugerencia de descripción para gomas nuevas. */
    public function updated($campo): void
    {
        if ($this->tipo === 'GOMA_NUEVA' && in_array($campo, ['ancho', 'perfil', 'rin'], true)
            && ($this->descripcion === '' || str_starts_with($this->descripcion, 'Goma '))
            && $this->ancho && $this->rin) {
            $this->descripcion = 'Goma '.($this->perfil ? "{$this->ancho}/{$this->perfil}R{$this->rin}" : "{$this->ancho}R{$this->rin}");
        }
    }

    public function guardar(InventarioService $inventario)
    {
        $esGoma = $this->tipo === TipoProducto::GOMA_NUEVA->value;
        $datos = $this->validate([
            'tipo' => ['required', Rule::enum(TipoProducto::class)],
            'descripcion' => ['required', 'string', 'max:120'],
            'marca' => ['nullable', 'string', 'max:40'],
            'ancho' => [Rule::requiredIf($esGoma), 'nullable', 'integer', 'min:1', 'max:999'],
            'perfil' => ['nullable', 'integer', 'min:1', 'max:255'],
            'rin' => [Rule::requiredIf($esGoma), 'nullable', 'integer', 'min:1', 'max:255'],
            'costo' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'existencia_minima' => ['required', 'integer', 'min:0'],
            'publicado_portal' => ['boolean'],
            'activo' => ['boolean'],
            'existencia_inicial' => ['nullable', 'integer', 'min:0'],
        ]);

        $medidaId = $esGoma ? Medida::obtener((int) $this->ancho, $this->perfil ? (int) $this->perfil : null, (int) $this->rin)->id : null;
        $valores = [
            'tipo' => $this->tipo,
            'descripcion' => $datos['descripcion'],
            'marca' => $datos['marca'] ?: null,
            'medida_id' => $medidaId,
            'costo' => $datos['costo'],
            'precio' => $datos['precio'],
            'existencia_minima' => $datos['existencia_minima'],
            'publicado_portal' => $this->publicado_portal,
            'activo' => $this->activo,
        ];

        if ($this->producto) {
            $this->producto->update($valores);
            $this->exito('Producto actualizado.');

            return null;
        }

        $producto = DB::transaction(function () use ($valores, $inventario) {
            $producto = Producto::create($valores);
            if ((int) $this->existencia_inicial > 0) {
                $inventario->entrada($producto, (int) $this->existencia_inicial, auth()->user(), 'Existencia inicial');
            }

            return $producto;
        });

        $this->avisarAlRedirigir("Producto «{$producto->descripcion}» creado.");

        return $this->redirectRoute('inventario.productos.editar', $producto, navigate: true);
    }

    public function registrarEntrada(InventarioService $inventario): void
    {
        $this->validate([
            'entrada_cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'entrada_nota' => ['nullable', 'string', 'max:150'],
        ]);

        if ($this->intentar(fn () => $inventario->entrada($this->producto, (int) $this->entrada_cantidad, auth()->user(), $this->entrada_nota ?: 'Entrada de mercancía'))) {
            $this->exito("Entrada de {$this->entrada_cantidad} registrada.");
            $this->reset('entrada_cantidad', 'entrada_nota');
            $this->ajuste_existencia = $this->producto->fresh()->existencia;
        }
    }

    public function registrarAjuste(InventarioService $inventario): void
    {
        $this->validate([
            'ajuste_existencia' => ['required', 'integer', 'min:0'],
            'ajuste_nota' => ['required', 'string', 'max:150'],
        ], [], ['ajuste_nota' => 'motivo del ajuste']);

        if ($this->intentar(fn () => $inventario->ajustarA($this->producto, (int) $this->ajuste_existencia, auth()->user(), $this->ajuste_nota))) {
            $this->exito('Ajuste registrado.');
            $this->reset('ajuste_nota');
        }
    }

    public function render()
    {
        return view('livewire.inventario.producto-form', [
            'movimientos' => $this->producto?->movimientos()->with('usuario')->latest('fecha')->latest('id')->limit(15)->get() ?? collect(),
            'existencia' => $this->producto?->fresh()->existencia,
        ])->title($this->producto ? 'Editar producto' : 'Nuevo producto');
    }
}

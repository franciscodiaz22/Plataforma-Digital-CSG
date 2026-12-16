<?php

namespace App\Livewire\Inventario;

use App\Enums\EstadoGomaUsada;
use App\Enums\Rol;
use App\Livewire\Concerns\ConAvisos;
use App\Models\GomaUsada;
use App\Models\Medida;
use App\Services\InventarioService;
use App\Services\QrService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** P04 · Goma usada: registrar (HU-02) y ficha por QR (HU-04). */
class GomaUsadaForm extends Component
{
    use ConAvisos;

    public ?GomaUsada $goma = null;

    public string $codigo_qr = '';
    public $ancho = '';
    public $perfil = '';
    public $rin = '';
    public string $marca = '';
    public $vida_restante_pct = 70;
    public $precio = '';
    public string $ubicacion = '';
    public string $fecha_ingreso = '';
    public string $nota_estado = '';

    public function mount(?GomaUsada $gomaUsada = null): void
    {
        if ($gomaUsada?->exists) {
            $this->authorize('view', $gomaUsada);
            $this->goma = $gomaUsada;
            $this->cargar();
        } else {
            $this->authorize('create', GomaUsada::class);
            $this->fecha_ingreso = today()->toDateString();
        }
    }

    private function cargar(): void
    {
        $g = $this->goma->fresh('medida');
        $this->goma = $g;
        $this->codigo_qr = $g->codigo_qr;
        $this->ancho = $g->medida->ancho;
        $this->perfil = $g->medida->perfil ?? '';
        $this->rin = $g->medida->rin;
        $this->marca = (string) $g->marca;
        $this->vida_restante_pct = $g->vida_restante_pct;
        $this->precio = $g->precio;
        $this->ubicacion = (string) $g->ubicacion;
        $this->fecha_ingreso = $g->fecha_ingreso->toDateString();
    }

    public function puedeEditar(): bool
    {
        return $this->goma
            ? auth()->user()->can('update', $this->goma)
            : auth()->user()->can('create', GomaUsada::class);
    }

    public function guardar(InventarioService $inventario)
    {
        abort_unless($this->puedeEditar(), 403);

        $datos = $this->validate([
            'codigo_qr' => ['nullable', 'string', 'size:10', 'regex:/^CSG-\d{6}$/i', Rule::unique('goma_usada', 'codigo_qr')->ignore($this->goma?->id)],
            'ancho' => ['required', 'integer', 'min:1', 'max:999'],
            'perfil' => ['nullable', 'integer', 'min:1', 'max:255'],
            'rin' => ['required', 'integer', 'min:1', 'max:255'],
            'marca' => ['nullable', 'string', 'max:40'],
            'vida_restante_pct' => ['required', 'integer', 'between:10,100'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'ubicacion' => ['nullable', 'string', 'max:20'],
            'fecha_ingreso' => ['required', 'date', 'before_or_equal:today'],
        ], ['codigo_qr.regex' => 'El código debe tener el formato CSG-000000.'], ['codigo_qr' => 'código QR']);

        $datos['medida_id'] = Medida::obtener((int) $this->ancho, $this->perfil ? (int) $this->perfil : null, (int) $this->rin)->id;
        $datos['marca'] = $datos['marca'] ?: null;
        $datos['ubicacion'] = $datos['ubicacion'] ?: null;

        if ($this->goma) {
            unset($datos['codigo_qr']); // la etiqueta ya está pegada a la goma
            $this->goma->update(collect($datos)->except('ancho', 'perfil', 'rin')->all());
            $this->cargar();
            $this->exito('Ficha actualizada.');

            return null;
        }

        $goma = $inventario->registrarGomaUsada($datos, auth()->user());
        $this->avisarAlRedirigir("Goma registrada con el código {$goma->codigo_qr}. Imprime y pega su etiqueta.");

        return $this->redirectRoute('inventario.usadas.ver', $goma, navigate: true);
    }

    public function cambiarEstado(string $estado, InventarioService $inventario): void
    {
        abort_unless($this->goma && auth()->user()->can('update', $this->goma), 403);

        if ($this->intentar(fn () => $inventario->cambiarEstadoUsada($this->goma, EstadoGomaUsada::from($estado), auth()->user(), $this->nota_estado ?: null))) {
            $this->cargar();
            $this->nota_estado = '';
            $this->exito("Estado cambiado a {$this->goma->estado->etiqueta()}.");
        }
    }

    /** «Agregar a la venta»: abre el mostrador con la goma ya agregada. */
    public function agregarAVenta()
    {
        $u = auth()->user();
        if ($u->esGerencia() || $u->tieneRol(Rol::CAJERO)) {
            return $this->redirect(route('ventas.nueva', ['usada' => $this->goma->id]), navigate: true);
        }
        if ($u->tieneRol(Rol::VENDEDOR)) {
            return $this->redirect(route('cotizaciones.nueva', ['usada' => $this->goma->id]), navigate: true);
        }
        abort(403);
    }

    public function render(QrService $qr)
    {
        $u = auth()->user();

        return view('livewire.inventario.goma-usada-form', [
            'editable' => $this->puedeEditar(),
            'svg' => $this->goma ? $qr->svg($this->goma->codigo_qr) : null,
            'siguienteCodigo' => $this->goma ? null : $qr->siguienteCodigo(),
            'movimientos' => $this->goma?->movimientos()->with('usuario')->latest('fecha')->get() ?? collect(),
            'venta' => $this->goma?->detalleVenta?->venta,
            'puedeVender' => $u->esGerencia() || $u->tieneRol(Rol::CAJERO, Rol::VENDEDOR),
        ])->title($this->goma ? "Goma {$this->goma->codigo_qr}" : 'Registrar goma usada');
    }
}

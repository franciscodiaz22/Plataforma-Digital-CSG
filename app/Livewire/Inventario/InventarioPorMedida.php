<?php

namespace App\Livewire\Inventario;

use App\Enums\EstadoGomaUsada;
use App\Enums\TipoProducto;
use App\Models\GomaUsada;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** P03 · Inventario por medida: buscador que filtra mientras se escribe (HU-02, HU-03, HU-12). */
#[Title('Inventario por medida')]
class InventarioPorMedida extends Component
{
    #[Url] public string $ancho = '';

    #[Url] public string $perfil = '';

    #[Url] public string $rin = '';

    #[Url] public string $texto = '';

    /** todas | nueva | usada | repuesto */
    #[Url] public string $condicion = 'todas';

    #[Url] public string $estadoUsada = 'DISPONIBLE';

    #[Url] public bool $soloBajoMinimo = false;

    public function limpiar(): void
    {
        $this->reset('ancho', 'perfil', 'rin', 'texto', 'soloBajoMinimo');
        $this->condicion = 'todas';
        $this->estadoUsada = 'DISPONIBLE';
    }

    private function filtrarMedida(Builder $q): Builder
    {
        $campos = array_filter(['ancho' => $this->ancho, 'perfil' => $this->perfil, 'rin' => $this->rin], fn ($v) => trim($v) !== '');
        if (! $campos) {
            return $q;
        }

        return $q->whereHas('medida', function (Builder $m) use ($campos) {
            foreach ($campos as $campo => $valor) {
                $m->whereRaw("CAST({$campo} AS CHAR) LIKE ?", [preg_replace('/\D/', '', $valor).'%']);
            }
        });
    }

    public function render()
    {
        $hayMedida = trim($this->ancho.$this->perfil.$this->rin) !== '';
        $texto = trim($this->texto);

        $productos = collect();
        if ($this->condicion !== 'usada') {
            $productos = Producto::query()->with('medida')
                ->when($this->condicion === 'nueva', fn ($q) => $q->where('tipo', TipoProducto::GOMA_NUEVA))
                ->when($this->condicion === 'repuesto', fn ($q) => $q->where('tipo', TipoProducto::REPUESTO))
                ->when($hayMedida, fn ($q) => $this->filtrarMedida($q))
                ->when($texto !== '', fn ($q) => $q->where(fn ($w) => $w->where('descripcion', 'like', "%{$texto}%")->orWhere('marca', 'like', "%{$texto}%")))
                ->when($this->soloBajoMinimo, fn ($q) => $q->bajoMinimo())
                ->orderByDesc('activo')->orderBy('tipo')->orderBy('descripcion')
                ->limit(200)->get();
        }

        $usadas = collect();
        if (in_array($this->condicion, ['todas', 'usada'], true) && ! $this->soloBajoMinimo) {
            $usadas = GomaUsada::query()->with('medida')
                ->when($this->estadoUsada !== 'todas', fn ($q) => $q->where('estado', $this->estadoUsada))
                ->when($hayMedida, fn ($q) => $this->filtrarMedida($q))
                ->when($texto !== '', fn ($q) => $q->where(fn ($w) => $w->where('marca', 'like', "%{$texto}%")->orWhere('codigo_qr', 'like', "%{$texto}%")->orWhere('ubicacion', 'like', "%{$texto}%")))
                ->orderBy('estado')->orderByDesc('vida_restante_pct')
                ->limit(200)->get();
        }

        return view('livewire.inventario.inventario-por-medida', [
            'productos' => $productos,
            'usadas' => $usadas,
            'estados' => EstadoGomaUsada::opciones(),
        ]);
    }
}

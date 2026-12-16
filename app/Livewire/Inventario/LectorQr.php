<?php

namespace App\Livewire\Inventario;

use App\Models\GomaUsada;
use App\Services\QrService;
use Livewire\Component;

/** Componente de cámara: lee la etiqueta QR y abre la ficha de la goma (HU-04). */
class LectorQr extends Component
{
    public string $codigo = '';

    public ?string $mensaje = null;

    public function leido(string $texto): void
    {
        $this->mensaje = null;
        $codigo = app(QrService::class)->extraerCodigo($texto);

        if (! $codigo) {
            $this->mensaje = 'Ese QR no es una etiqueta de CSG.';

            return;
        }

        $goma = GomaUsada::where('codigo_qr', $codigo)->first();
        if (! $goma) {
            $this->mensaje = "No hay ninguna goma usada con el código {$codigo}.";

            return;
        }

        $this->redirectRoute('inventario.usadas.ver', $goma, navigate: true);
    }

    public function buscar(): void
    {
        $this->leido($this->codigo);
    }

    public function render()
    {
        return view('livewire.inventario.lector-qr');
    }
}

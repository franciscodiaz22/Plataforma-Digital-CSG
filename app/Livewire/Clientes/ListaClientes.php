<?php

namespace App\Livewire\Clientes;

use App\Enums\TipoCliente;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Cliente;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** P08 · Lista de clientes. */
#[Title('Clientes y plan de flota')]
class ListaClientes extends Component
{
    use ConAvisos, WithPagination;

    #[Url] public string $buscar = '';
    #[Url] public bool $soloFlota = false;

    public bool $creando = false;
    public string $tipo = 'PERSONA';
    public string $nombre = '';
    public string $rnc_cedula = '';
    public string $telefono = '';
    public string $email = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Cliente::class);
    }

    public function updating($campo): void
    {
        if (in_array($campo, ['buscar', 'soloFlota'], true)) {
            $this->resetPage();
        }
    }

    public function crear()
    {
        $this->authorize('create', Cliente::class);
        $datos = $this->validate([
            'tipo' => ['required', Rule::enum(TipoCliente::class)],
            'nombre' => ['required', 'string', 'max:120'],
            'rnc_cedula' => ['nullable', 'string', 'max:15', 'regex:/^[0-9-]+$/', 'unique:cliente,rnc_cedula'],
            'telefono' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
        ], [], ['rnc_cedula' => 'RNC o cédula']);

        $datos['rnc_cedula'] = $datos['rnc_cedula'] ? preg_replace('/\D/', '', $datos['rnc_cedula']) : null;
        $datos['email'] = $datos['email'] ?: null;
        $cliente = Cliente::create($datos);

        $this->avisarAlRedirigir("Cliente {$cliente->nombre} creado.");

        return $this->redirectRoute('clientes.ver', $cliente, navigate: true);
    }

    public function render()
    {
        $clientes = Cliente::query()
            ->with('planFlota')
            ->buscar($this->buscar)
            ->when($this->soloFlota, fn ($q) => $q->whereHas('planFlota', fn ($p) => $p->where('activo', true)))
            ->orderBy('nombre')
            ->paginate(20);

        return view('livewire.clientes.lista-clientes', ['clientes' => $clientes]);
    }
}

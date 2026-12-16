<?php

namespace App\Livewire\Usuarios;

use App\Enums\Rol;
use App\Livewire\Concerns\ConAvisos;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Attributes\Title;
use Livewire\Component;

/** M1 · Usuarios y roles. También emite el token de la API para «CSG Conector». Solo gerencia. */
#[Title('Usuarios')]
class GestionUsuarios extends Component
{
    use ConAvisos;

    public ?int $editando = null;
    public bool $formulario = false;
    public string $nombre = '';
    public string $email = '';
    public string $rol = 'CAJERO';
    public bool $activo = true;
    public string $password = '';

    public ?string $tokenNuevo = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Usuario::class);
    }

    public function nuevo(): void
    {
        $this->reset('editando', 'nombre', 'email', 'password');
        $this->rol = Rol::CAJERO->value;
        $this->activo = true;
        $this->formulario = true;
        $this->resetValidation();
    }

    public function editar(int $id): void
    {
        $u = Usuario::findOrFail($id);
        $this->editando = $u->id;
        $this->nombre = $u->nombre;
        $this->email = $u->email;
        $this->rol = $u->rol->value;
        $this->activo = $u->activo;
        $this->password = '';
        $this->formulario = true;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->authorize('viewAny', Usuario::class);
        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120', Rule::unique('usuario', 'email')->ignore($this->editando)],
            'rol' => ['required', Rule::enum(Rol::class)],
            'activo' => ['boolean'],
            'password' => [$this->editando ? 'nullable' : 'required', Password::min(8)],
        ], [], ['password' => 'contraseña']);

        if ($this->editando === auth()->id() && (! $this->activo || $this->rol !== Rol::GERENCIA->value)) {
            $this->error('No puedes quitarte el rol de gerencia ni desactivarte a ti mismo.');

            return;
        }

        $valores = collect($datos)->only('nombre', 'email', 'rol', 'activo')->all();
        if ($this->password !== '') {
            $valores['password_hash'] = Hash::make($this->password);
        }

        if ($this->editando) {
            Usuario::findOrFail($this->editando)->update($valores);
            $this->exito('Usuario actualizado.');
        } else {
            Usuario::create($valores);
            $this->exito('Usuario creado.');
        }
        $this->formulario = false;
        $this->reset('editando', 'password');
    }

    /** Token de solo lectura para el complemento «CSG Conector» del portal WordPress. */
    public function crearToken(): void
    {
        $this->authorize('viewAny', Usuario::class);
        $this->tokenNuevo = auth()->user()
            ->createToken('CSG Conector', [config('csg.api.habilidad_portal')])
            ->plainTextToken;
    }

    public function revocarToken(int $id): void
    {
        $this->authorize('viewAny', Usuario::class);
        PersonalAccessToken::whereKey($id)->delete();
        $this->tokenNuevo = null;
        $this->exito('Token revocado: el portal ya no podrá consultar con él.');
    }

    public function render()
    {
        return view('livewire.usuarios.gestion-usuarios', [
            'usuarios' => Usuario::orderBy('rol')->orderBy('nombre')->get(),
            'roles' => Rol::opciones(),
            'tokens' => PersonalAccessToken::with('tokenable')->latest()->get(),
        ]);
    }
}

<div>
    <x-titulo subtitulo="Cinco roles: gerencia, cajero, almacén, técnico y vendedor">
        Usuarios
        <x-slot:acciones><button wire:click="nuevo" class="btn-primario">+ Nuevo usuario</button></x-slot:acciones>
    </x-titulo>

    @if ($formulario)
        <form wire:submit="guardar" class="tarjeta mb-6 grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-campo etiqueta="Nombre" for="nombre"><input wire:model="nombre" id="nombre" class="campo"></x-campo>
            <x-campo etiqueta="Correo" for="email"><input wire:model="email" id="email" type="email" class="campo"></x-campo>
            <x-campo etiqueta="Rol" for="rol"><select wire:model="rol" id="rol" class="campo">@foreach ($roles as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
            <x-campo :etiqueta="$editando ? 'Nueva contraseña (opcional)' : 'Contraseña'" for="password"><input wire:model="password" id="password" type="password" class="campo" autocomplete="new-password"></x-campo>
            <div class="flex items-end gap-3">
                <label class="inline-flex items-center gap-2 pb-2 text-sm"><input type="checkbox" wire:model="activo" class="rounded"> Activo</label>
                <button class="btn-primario ml-auto">Guardar</button>
                <button type="button" wire:click="$set('formulario', false)" class="btn-secundario">✕</button>
            </div>
        </form>
    @endif

    <x-tarjeta class="mb-6">
        <div class="-mx-4 -my-4 overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Creado</th><th></th></tr></thead>
                <tbody>
                @foreach ($usuarios as $u)
                    <tr class="{{ $u->activo ? '' : 'opacity-50' }}">
                        <td class="font-semibold">{{ $u->nombre }}</td>
                        <td>{{ $u->email }}</td>
                        <td><x-estado :valor="$u->rol" /></td>
                        <td><x-estado :texto="$u->activo ? 'Activo' : 'Inactivo'" :color="$u->activo ? 'verde' : 'gris'" /></td>
                        <td>@fecha($u->creado_en)</td>
                        <td class="text-right"><button wire:click="editar({{ $u->id }})" class="enlace text-xs">Editar</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-tarjeta>

    <x-tarjeta titulo="API del portal · token de «CSG Conector»">
        <x-slot:acciones><button wire:click="crearToken" class="btn-amarillo btn-chico">Generar token</button></x-slot:acciones>
        <p class="mb-3 text-sm text-slate-600">
            El complemento de WordPress consulta <code class="rounded bg-slate-100 px-1">GET {{ url('/api/v1/disponibilidad') }}?ancho=205&amp;perfil=55&amp;rin=16</code>
            con el encabezado <code class="rounded bg-slate-100 px-1">Authorization: Bearer &lt;token&gt;</code>. Solo lectura, {{ config('csg.api.peticiones_por_minuto') }} peticiones por minuto.
        </p>
        @if ($tokenNuevo)
            <div class="mb-4 rounded-lg border border-csg-amarillo bg-csg-amarillo-50 p-3 text-sm">
                <div class="font-semibold">Copia el token ahora; no se vuelve a mostrar:</div>
                <code class="mt-1 block font-mono text-xs break-all select-all">{{ $tokenNuevo }}</code>
            </div>
        @endif
        @if ($tokens->isEmpty())
            <x-vacio>No hay tokens emitidos.</x-vacio>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($tokens as $t)
                    <li class="flex items-center justify-between py-2">
                        <span><strong>{{ $t->name }}</strong> · emitido por {{ $t->tokenable?->nombre }} el @fecha($t->created_at) · último uso: {{ $t->last_used_at ? \App\Support\Formato::fecha($t->last_used_at, true) : 'nunca' }}</span>
                        <button wire:click="revocarToken({{ $t->id }})" wire:confirm="¿Revocar este token? El portal dejará de mostrar existencias hasta configurar uno nuevo." class="text-xs font-semibold text-red-600">Revocar</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-tarjeta>
</div>

<div>
    <x-titulo subtitulo="Busca por nombre, teléfono o RNC">
        Clientes y plan de flota
        <x-slot:acciones>
            @can('create', App\Models\Cliente::class)
                <button class="btn-primario" wire:click="$toggle('creando')">{{ $creando ? 'Cerrar' : '+ Nuevo cliente' }}</button>
            @endcan
        </x-slot:acciones>
    </x-titulo>

    @if ($creando)
        <form wire:submit="crear" class="tarjeta mb-5 grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-campo etiqueta="Tipo" for="tipo"><select wire:model="tipo" id="tipo" class="campo">@foreach (App\Enums\TipoCliente::opciones() as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
            <x-campo etiqueta="Nombre" for="nombre" class="lg:col-span-2"><input wire:model="nombre" id="nombre" class="campo"></x-campo>
            <x-campo etiqueta="Teléfono" for="telefono"><input wire:model="telefono" id="telefono" class="campo" placeholder="809-555-0000"></x-campo>
            <x-campo etiqueta="RNC o cédula" for="rnc_cedula" ayuda="Solo si necesita crédito fiscal"><input wire:model="rnc_cedula" id="rnc_cedula" class="campo"></x-campo>
            <x-campo etiqueta="Correo" for="email" class="lg:col-span-2"><input wire:model="email" id="email" type="email" class="campo"></x-campo>
            <div class="flex items-end lg:col-span-3 lg:justify-end"><button class="btn-primario">Guardar cliente</button></div>
        </form>
    @endif

    <div class="tarjeta mb-5 flex flex-wrap items-center gap-3 p-4">
        <input wire:model.live.debounce.300ms="buscar" class="campo flex-1" placeholder="Nombre, teléfono o RNC…">
        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="soloFlota" class="rounded"> Solo plan de flota</label>
    </div>

    <x-tarjeta>
        @if ($clientes->isEmpty())
            <x-vacio>No hay clientes con esa búsqueda.</x-vacio>
        @else
            <div class="-mx-4 -my-4 overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Nombre</th><th>Tipo</th><th>RNC / cédula</th><th>Teléfono</th><th>Plan de flota</th><th class="text-right">Saldo</th></tr></thead>
                    <tbody>
                    @foreach ($clientes as $c)
                        @php $saldo = $c->saldoPendiente(); $plan = $c->planActivo(); @endphp
                        <tr>
                            <td><a href="{{ route('clientes.ver', $c) }}" class="enlace" wire:navigate>{{ $c->nombre }}</a></td>
                            <td><x-estado :valor="$c->tipo" /></td>
                            <td>{{ $c->rnc_cedula ?? '—' }}</td>
                            <td>{{ $c->telefono }}</td>
                            <td>@if ($plan) <x-estado color="amarillo" texto="Flota · {{ (float) $plan->descuento_pct }} %" /> @else — @endif</td>
                            <td class="text-right font-semibold {{ $saldo > 0 ? 'text-red-700' : '' }}">@dinero($saldo)</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-tarjeta>
    <div class="mt-4">{{ $clientes->links() }}</div>
</div>

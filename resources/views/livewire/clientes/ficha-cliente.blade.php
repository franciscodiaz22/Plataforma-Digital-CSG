<div>
    <x-titulo :subtitulo="$cliente->tipo->etiqueta().' · '.$cliente->telefono.($cliente->rnc_cedula ? ' · RNC '.$cliente->rnc_cedula : '')">
        {{ $cliente->nombre }}
        <x-slot:acciones>
            @if ($puedeVender) <x-boton variante="amarillo" :href="route('ventas.nueva', ['cliente' => $cliente->id])">+ Venta</x-boton> @endif
            @if ($puedeCotizar) <x-boton :href="route('cotizaciones.nueva', ['cliente' => $cliente->id])">+ Cotización</x-boton> @endif
            <x-boton variante="secundario" :href="route('clientes')">← Clientes</x-boton>
        </x-slot:acciones>
    </x-titulo>

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-dato etiqueta="Saldo pendiente" :alerta="$saldo > 0">@dinero($saldo)</x-dato>
        <x-dato etiqueta="Crédito disponible">@dinero($disponible)</x-dato>
        <x-dato etiqueta="Descuento de flota">{{ $cliente->planActivo() ? (float) $cliente->planFlota->descuento_pct.' %' : '—' }}</x-dato>
        <x-dato etiqueta="Vehículos">{{ $vehiculos->count() }}</x-dato>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Datos --}}
        <form wire:submit="guardarDatos" class="tarjeta space-y-4 p-4">
            <h2 class="font-bold">Datos del cliente</h2>
            <fieldset @disabled(! $editable) class="grid gap-4 sm:grid-cols-2">
                <x-campo etiqueta="Tipo" for="tipo"><select wire:model="tipo" id="tipo" class="campo">@foreach (App\Enums\TipoCliente::opciones() as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
                <x-campo etiqueta="Nombre" for="nombre"><input wire:model="nombre" id="nombre" class="campo"></x-campo>
                <x-campo etiqueta="Teléfono" for="telefono"><input wire:model="telefono" id="telefono" class="campo"></x-campo>
                <x-campo etiqueta="RNC o cédula" for="rnc_cedula" ayuda="Solo para crédito fiscal (E31)"><input wire:model="rnc_cedula" id="rnc_cedula" class="campo"></x-campo>
                <x-campo etiqueta="Correo" for="email" class="sm:col-span-2"><input wire:model="email" id="email" type="email" class="campo"></x-campo>
            </fieldset>
            @if ($editable)
                <div class="flex flex-wrap justify-between gap-2">
                    @if ($gerencia)
                        <button type="button" wire:click="anonimizar" wire:confirm="¿Anonimizar los datos personales de este cliente? No se puede deshacer. Las ventas y los e-CF se conservan." class="btn-secundario btn-chico">Anonimizar datos (Ley 172-13)</button>
                    @else <span></span> @endif
                    <button class="btn-primario">Guardar datos</button>
                </div>
            @endif
        </form>

        {{-- Plan de flota --}}
        <form wire:submit="guardarPlan" class="tarjeta space-y-4 p-4">
            <div class="flex items-center justify-between">
                <h2 class="font-bold">Plan de flota</h2>
                @if ($cliente->planFlota)
                    <x-estado :texto="$cliente->planFlota->activo ? 'Activo' : 'Inactivo'" :color="$cliente->planFlota->activo ? 'verde' : 'gris'" />
                @else
                    <x-estado texto="Sin plan" color="gris" />
                @endif
            </div>
            <fieldset @disabled(! $gerencia) class="grid gap-4 sm:grid-cols-2">
                <x-campo etiqueta="Descuento (0 a 30 %)" for="descuento_pct"><input wire:model="descuento_pct" id="descuento_pct" type="number" step="0.01" min="0" max="30" class="campo"></x-campo>
                <x-campo etiqueta="Límite de crédito (RD$)" for="limite_credito"><input wire:model="limite_credito" id="limite_credito" type="number" step="0.01" min="0" class="campo"></x-campo>
                <x-campo etiqueta="Días de crédito" for="dias_credito"><input wire:model="dias_credito" id="dias_credito" type="number" min="0" class="campo"></x-campo>
                <x-campo etiqueta="Fecha de inicio" for="fecha_inicio"><input wire:model="fecha_inicio" id="fecha_inicio" type="date" class="campo"></x-campo>
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="plan_activo" class="rounded"> Plan activo</label>
            </fieldset>
            @if ($gerencia)
                <div class="flex justify-end"><button class="btn-primario">{{ $cliente->planFlota ? 'Guardar plan' : 'Inscribir en plan de flota' }}</button></div>
            @else
                <p class="text-xs text-slate-500">Solo gerencia inscribe o cambia el plan de flota.</p>
            @endif
        </form>

        {{-- Vehículos --}}
        <x-tarjeta titulo="Vehículos">
            @if ($vehiculos->isEmpty())
                <x-vacio>Sin vehículos registrados.</x-vacio>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($vehiculos as $v)
                        <li class="flex items-center justify-between py-2">
                            <div><span class="font-mono font-bold">{{ $v->placa }}</span> · {{ $v->marca }} {{ $v->modelo }} <x-estado :texto="$v->tipoVehiculo->nombre" color="azul" /></div>
                            @if ($editable)
                                <button wire:click="quitarVehiculo({{ $v->id }})" wire:confirm="¿Quitar el vehículo {{ $v->placa }}?" class="text-xs font-semibold text-red-600">Quitar</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($editable)
                <form wire:submit="agregarVehiculo" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-5">
                    <x-campo etiqueta="Placa" for="placa"><input wire:model="placa" id="placa" class="campo uppercase" maxlength="10"></x-campo>
                    <x-campo etiqueta="Tipo" for="tipo_vehiculo_id"><select wire:model="tipo_vehiculo_id" id="tipo_vehiculo_id" class="campo"><option value="">—</option>@foreach ($tipos as $t)<option value="{{ $t->id }}">{{ $t->nombre }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Marca" for="marca"><input wire:model="marca" id="marca" class="campo"></x-campo>
                    <x-campo etiqueta="Modelo" for="modelo"><input wire:model="modelo" id="modelo" class="campo"></x-campo>
                    <div class="flex items-end"><button class="btn-secundario w-full">Agregar</button></div>
                </form>
            @endif
        </x-tarjeta>

        {{-- Cuentas por cobrar --}}
        <x-tarjeta titulo="Cuentas por cobrar">
            @if ($cuentas->isEmpty())
                <x-vacio>Sin ventas a crédito.</x-vacio>
            @else
                <table class="tabla">
                    <thead><tr><th>Venta</th><th>Vence</th><th class="text-right">A crédito</th><th class="text-right">Saldo</th><th>Estado</th></tr></thead>
                    <tbody>
                    @foreach ($cuentas as $cx)
                        <tr>
                            <td>#{{ $cx->venta_id }}</td>
                            <td class="{{ $cx->estaVencida() ? 'font-bold text-red-700' : '' }}">@fecha($cx->vence)</td>
                            <td class="text-right">@dinero($cx->monto)</td>
                            <td class="text-right font-semibold">@dinero($cx->saldo())</td>
                            <td><x-estado :valor="$cx->estado" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </x-tarjeta>

        <x-tarjeta titulo="Últimas ventas" class="lg:col-span-2">
            @if ($ventas->isEmpty())
                <x-vacio>Sin ventas.</x-vacio>
            @else
                <div class="-mx-4 -my-4 overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th>#</th><th>Fecha</th><th>Condición</th><th class="text-right">Total</th><th>Estado</th><th>e-CF</th></tr></thead>
                        <tbody>
                        @foreach ($ventas as $v)
                            <tr>
                                <td>@if ($puedeVender)<a href="{{ route('ventas.cobro', $v) }}" class="enlace" wire:navigate>{{ $v->id }}</a>@else {{ $v->id }} @endif</td>
                                <td>@fecha($v->fecha, true)</td>
                                <td><x-estado :valor="$v->condicion" /></td>
                                <td class="text-right">@dinero($v->total)</td>
                                <td><x-estado :valor="$v->estado" /></td>
                                <td>{{ $v->comprobanteEcf?->encf ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-tarjeta>
    </div>
</div>

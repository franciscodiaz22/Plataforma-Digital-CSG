@php use App\Enums\Rol; @endphp
<div wire:poll.60s>
    <x-titulo subtitulo="{{ now()->translatedFormat('l j \\d\\e F \\d\\e Y') }} · {{ $u->rol->etiqueta() }}">
        Hola, {{ \Illuminate\Support\Str::before($u->nombre, ' ') }}
        <x-slot:acciones>
            @if ($ve(Rol::CAJERO)) <x-boton variante="amarillo" :href="route('ventas.nueva')">+ Nueva venta</x-boton> @endif
            @if ($ve(Rol::VENDEDOR)) <x-boton :href="route('cotizaciones.nueva')">+ Nueva cotización</x-boton> @endif
            <x-boton variante="secundario" :href="route('inventario')">Buscar medida</x-boton>
        </x-slot:acciones>
    </x-titulo>

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @isset($totalHoy)
            <x-dato :etiqueta="$u->esGerencia() ? 'Vendido hoy' : 'Mis ventas de hoy'">@dinero($totalHoy)</x-dato>
            <x-dato etiqueta="Cobrado hoy">@dinero($cobradoHoy)</x-dato>
            <x-dato etiqueta="e-CF pendientes o rechazados" :alerta="$ecfPendientes > 0">{{ $ecfPendientes }}</x-dato>
            <x-dato etiqueta="Cuentas por cobrar vencidas" :alerta="$cxcVencidas > 0">{{ $cxcVencidas }}</x-dato>
        @endisset
        @isset($cotizaciones)
            <x-dato etiqueta="Cotizaciones abiertas">{{ $cotizaciones->count() }}</x-dato>
        @endisset
        @isset($bajoMinimo)
            <x-dato etiqueta="Productos bajo el mínimo" :alerta="$bajoMinimo->isNotEmpty()">{{ $bajoMinimo->count() }}</x-dato>
            <x-dato etiqueta="Gomas usadas disponibles">{{ $usadasDisponibles }}</x-dato>
        @endisset
        @isset($trabajos)
            <x-dato etiqueta="Mis trabajos (7 días)">{{ $trabajos->count() }}</x-dato>
        @endisset
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        @isset($ventasHoy)
            <x-tarjeta titulo="Ventas de hoy">
                <x-slot:acciones><a href="{{ route('ventas') }}" class="enlace text-sm" wire:navigate>Ver todas</a></x-slot:acciones>
                @if ($ventasHoy->isEmpty())
                    <x-vacio>Todavía no hay ventas hoy.</x-vacio>
                @else
                    <div class="-mx-4 -my-4 overflow-x-auto">
                        <table class="tabla">
                            <thead><tr><th>#</th><th>Hora</th><th>Cliente</th><th class="text-right">Total</th><th>Estado</th><th>e-CF</th></tr></thead>
                            <tbody>
                            @foreach ($ventasHoy as $v)
                                <tr>
                                    <td><a class="enlace" href="{{ route('ventas.cobro', $v) }}" wire:navigate>{{ $v->id }}</a></td>
                                    <td>{{ $v->fecha->format('h:i a') }}</td>
                                    <td>{{ $v->cliente?->nombre ?? 'Consumidor final' }}</td>
                                    <td class="text-right font-semibold">@dinero($v->total)</td>
                                    <td><x-estado :valor="$v->estado" /></td>
                                    <td>@if ($v->comprobanteEcf) <x-estado :valor="$v->comprobanteEcf->estado" /> @else <span class="text-xs text-slate-400">—</span> @endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-tarjeta>
        @endisset

        @isset($bajoMinimo)
            <x-tarjeta titulo="Gomas y repuestos bajo el mínimo">
                @if ($bajoMinimo->isEmpty())
                    <x-vacio>Todo el inventario está por encima del mínimo.</x-vacio>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($bajoMinimo as $p)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div>
                                    <div class="font-semibold">{{ $p->nombreCompleto() }}</div>
                                    <div class="text-xs text-slate-500">{{ $p->tipo->etiqueta() }} @if($p->medida) · {{ $p->medida->etiqueta() }} @endif</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-bold text-red-700">{{ $p->existencia }} <span class="text-xs font-normal text-slate-500">/ mín. {{ $p->existencia_minima }}</span></div>
                                    @can('update', $p) <a href="{{ route('inventario.productos.editar', $p) }}" class="enlace text-xs" wire:navigate>Registrar entrada</a> @endcan
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-tarjeta>
        @endisset

        @isset($cotizaciones)
            <x-tarjeta :titulo="$u->tieneRol(Rol::VENDEDOR) ? 'Mis cotizaciones abiertas' : 'Cotizaciones abiertas'">
                @if ($cotizaciones->isEmpty())
                    <x-vacio>No hay cotizaciones abiertas.</x-vacio>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($cotizaciones as $c)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div>
                                    <a href="{{ route('cotizaciones.ver', $c) }}" class="enlace" wire:navigate>Cotización #{{ $c->id }}</a>
                                    <div class="text-xs text-slate-500">{{ $c->cliente?->nombre ?? 'Cliente sin registrar' }} · vence @fecha($c->vence)</div>
                                </div>
                                <div class="font-semibold">@dinero($c->total())</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-tarjeta>
        @endisset

        @isset($trabajos)
            <x-tarjeta titulo="Mis trabajos de los últimos 7 días">
                @if ($trabajos->isEmpty())
                    <x-vacio>No tienes trabajos asignados.</x-vacio>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($trabajos as $t)
                            <li class="py-2">
                                <div class="flex justify-between gap-2">
                                    <span class="font-semibold">Venta #{{ $t->id }} · {{ $t->vehiculo?->etiqueta() ?? 'Sin vehículo' }}</span>
                                    <span class="text-xs text-slate-500">@fecha($t->fecha, true)</span>
                                </div>
                                <div class="text-sm text-slate-600">{{ $t->detalles->map->descripcion()->join(' · ') }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-tarjeta>
        @endisset
    </div>
</div>

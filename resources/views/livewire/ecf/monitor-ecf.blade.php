<div wire:poll.10s>
    <x-titulo subtitulo="Los e-CF se envían por la cola con reintentos; la caja nunca se detiene">
        Facturación electrónica (e-CF)
        <x-slot:acciones><button wire:click="reencolarTodos" class="btn-secundario">Reenviar pendientes</button></x-slot:acciones>
    </x-titulo>

    @if ($contingencia)
        <div class="mb-5 rounded-xl border border-csg-amarillo bg-csg-amarillo-50 p-4 text-sm">
            <strong>Modo de contingencia.</strong>
            El proveedor de e-CF no está respondiendo ({{ $atascados }} comprobante(s) con intentos fallidos).
            Las ventas siguen normalmente; los comprobantes quedan PENDIENTES y se reenvían cada 5 minutos.
        </div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($estados as $v => $e)
            <x-dato :etiqueta="$e" :alerta="in_array($v, ['RECHAZADO']) && ($conteo[$v] ?? 0) > 0">{{ $conteo[$v] ?? 0 }}</x-dato>
        @endforeach
    </div>

    @if ($sinEcf->isNotEmpty())
        <x-tarjeta titulo="Ventas cerradas sin e-CF" class="mb-6">
            <ul class="divide-y divide-slate-100">
                @foreach ($sinEcf as $v)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                        <span>Venta <a href="{{ route('ventas.cobro', $v) }}" class="enlace" wire:navigate>#{{ $v->id }}</a> · @fecha($v->fecha) · {{ $v->cliente?->nombre ?? 'Consumidor final' }}</span>
                        <span class="flex gap-2">
                            <button wire:click="emitir({{ $v->id }}, 'E32')" class="btn-secundario btn-chico">Emitir E32</button>
                            @if ($v->cliente?->rnc_cedula) <button wire:click="emitir({{ $v->id }}, 'E31')" class="btn-primario btn-chico">Emitir E31</button> @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-tarjeta>
    @endif

    <div class="tarjeta mb-5 p-4 sm:w-64">
        <x-campo etiqueta="Estado"><select wire:model.live="estado" class="campo"><option value="">Todos</option>@foreach ($estados as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
    </div>

    <x-tarjeta>
        @if ($comprobantes->isEmpty())
            <x-vacio>No hay comprobantes.</x-vacio>
        @else
            <div class="-mx-4 -my-4 overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>e-NCF</th><th>Tipo</th><th>Venta</th><th>Cliente</th><th>Estado</th><th class="text-right">Intentos</th><th>Track ID</th><th>Enviado</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($comprobantes as $c)
                        <tr>
                            <td class="font-mono font-bold">{{ $c->encf }}</td>
                            <td>{{ $c->tipo_ecf->value }}</td>
                            <td><a href="{{ route('ventas.cobro', $c->venta_id) }}" class="enlace" wire:navigate>#{{ $c->venta_id }}</a></td>
                            <td>{{ $c->venta->cliente?->nombre ?? 'Consumidor final' }}</td>
                            <td><x-estado :valor="$c->estado" /></td>
                            <td class="text-right">{{ $c->intentos }}</td>
                            <td class="font-mono text-xs">{{ $c->track_id ?? '—' }}</td>
                            <td class="whitespace-nowrap">@fecha($c->fecha_envio, true)</td>
                            <td class="text-right">
                                @if (in_array($c->estado, [App\Enums\EstadoEcf::PENDIENTE, App\Enums\EstadoEcf::RECHAZADO, App\Enums\EstadoEcf::ENVIADO]))
                                    <button wire:click="reintentar({{ $c->id }})" class="btn-secundario btn-chico">Reintentar</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-tarjeta>
    <div class="mt-4">{{ $comprobantes->links() }}</div>
</div>

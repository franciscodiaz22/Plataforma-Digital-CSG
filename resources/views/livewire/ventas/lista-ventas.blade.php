<div>
    <x-titulo subtitulo="Total sin anuladas en el filtro: {{ \App\Support\Formato::dinero($totalFiltrado) }}">
        Ventas
        <x-slot:acciones><x-boton variante="amarillo" :href="route('ventas.nueva')">+ Nueva venta</x-boton></x-slot:acciones>
    </x-titulo>
    <div class="tarjeta mb-5 grid gap-3 p-4 sm:grid-cols-5">
        <x-campo etiqueta="Desde"><input type="date" wire:model.live="desde" class="campo"></x-campo>
        <x-campo etiqueta="Hasta"><input type="date" wire:model.live="hasta" class="campo"></x-campo>
        <x-campo etiqueta="Estado"><select wire:model.live="estado" class="campo"><option value="">Todos</option>@foreach ($estados as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
        <x-campo etiqueta="Condición"><select wire:model.live="condicion" class="campo"><option value="">Todas</option>@foreach ($condiciones as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
        <x-campo etiqueta="Cliente o #"><input wire:model.live.debounce.300ms="buscar" class="campo"></x-campo>
    </div>
    <x-tarjeta>
        @if ($ventas->isEmpty())
            <x-vacio>No hay ventas con esos filtros.</x-vacio>
        @else
            <div class="-mx-4 -my-4 overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Condición</th><th class="text-right">Total</th><th class="text-right">Pagado</th><th>Estado</th><th>e-CF</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($ventas as $v)
                        <tr class="{{ $v->estado === App\Enums\EstadoVenta::ANULADA ? 'opacity-50' : '' }}">
                            <td><a href="{{ route('ventas.cobro', $v) }}" class="enlace" wire:navigate>{{ $v->id }}</a></td>
                            <td class="whitespace-nowrap">@fecha($v->fecha, true)</td>
                            <td>{{ $v->cliente?->nombre ?? 'Consumidor final' }}</td>
                            <td><x-estado :valor="$v->condicion" /></td>
                            <td class="text-right font-semibold">@dinero($v->total)</td>
                            <td class="text-right">@dinero($v->pagado)</td>
                            <td><x-estado :valor="$v->estado" /></td>
                            <td>@if ($v->comprobanteEcf) <span class="font-mono text-xs">{{ $v->comprobanteEcf->encf }}</span> <x-estado :valor="$v->comprobanteEcf->estado" /> @else — @endif</td>
                            <td class="text-right whitespace-nowrap">
                                @can('anular', $v)
                                    @if ($v->estado !== App\Enums\EstadoVenta::ANULADA)
                                        <form method="POST" action="{{ route('ventas.anular', $v) }}" class="inline" onsubmit="return confirm('¿Anular la venta #{{ $v->id }}? Los productos vuelven al inventario.')">
                                            @csrf
                                            <button class="text-xs font-semibold text-red-600 hover:underline">Anular</button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-tarjeta>
    <div class="mt-4">{{ $ventas->links() }}</div>
</div>

<div>
    <x-titulo subtitulo="Las abiertas reservan sus gomas usadas hasta que se vendan o venzan">
        Cotizaciones
        <x-slot:acciones><x-boton :href="route('cotizaciones.nueva')">+ Nueva cotización</x-boton></x-slot:acciones>
    </x-titulo>
    <div class="tarjeta mb-5 grid gap-3 p-4 sm:grid-cols-3">
        <x-campo etiqueta="Estado"><select wire:model.live="estado" class="campo"><option value="">Todos</option>@foreach ($estados as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
        <x-campo etiqueta="Cliente" class="sm:col-span-2"><input wire:model.live.debounce.300ms="buscar" class="campo" placeholder="Nombre, teléfono o RNC"></x-campo>
    </div>
    <x-tarjeta>
        @if ($cotizaciones->isEmpty())
            <x-vacio>No hay cotizaciones con esos filtros.</x-vacio>
        @else
            <div class="-mx-4 -my-4 overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th>Vence</th><th class="text-right">Total</th><th>Estado</th></tr></thead>
                    <tbody>
                    @foreach ($cotizaciones as $c)
                        <tr>
                            <td><a href="{{ route('cotizaciones.ver', $c) }}" class="enlace" wire:navigate>{{ $c->id }}</a></td>
                            <td>@fecha($c->fecha, true)</td>
                            <td>{{ $c->cliente?->nombre ?? 'Sin registrar' }}</td>
                            <td>{{ $c->vendedor->nombre }}</td>
                            <td>@fecha($c->vence)</td>
                            <td class="text-right font-semibold">@dinero($c->total())</td>
                            <td><x-estado :valor="$c->estado" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-tarjeta>
    <div class="mt-4">{{ $cotizaciones->links() }}</div>
</div>

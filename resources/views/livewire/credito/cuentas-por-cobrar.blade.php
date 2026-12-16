<div>
    <x-titulo subtitulo="Ventas a crédito de clientes de flota. Los abonos se registran como pagos de la venta.">Cuentas por cobrar</x-titulo>
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-dato etiqueta="Total por cobrar">@dinero($totalPorCobrar)</x-dato>
        <x-dato etiqueta="Vencido" :alerta="$totalVencido > 0">@dinero($totalVencido)</x-dato>
    </div>
    <div class="tarjeta mb-5 flex flex-wrap items-end gap-3 p-4">
        <x-campo etiqueta="Estado"><select wire:model.live="estado" class="campo"><option value="">Todos</option>@foreach ($estados as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
        <x-campo etiqueta="Cliente" class="flex-1"><input wire:model.live.debounce.300ms="buscar" class="campo" placeholder="Nombre, teléfono o RNC"></x-campo>
        <label class="inline-flex items-center gap-2 pb-2 text-sm"><input type="checkbox" wire:model.live="soloVencidas" class="rounded"> Solo vencidas</label>
    </div>
    <x-tarjeta>
        @if ($cuentas->isEmpty())
            <x-vacio>No hay cuentas con esos filtros.</x-vacio>
        @else
            <div class="-mx-4 -my-4 overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Cliente</th><th>Venta</th><th>Vence</th><th class="text-right">A crédito</th><th class="text-right">Saldo</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($cuentas as $c)
                        <tr class="{{ $c->estaVencida() ? 'bg-red-50' : '' }}">
                            <td><a href="{{ route('clientes.ver', $c->cliente) }}" class="enlace" wire:navigate>{{ $c->cliente->nombre }}</a></td>
                            <td><a href="{{ route('ventas.cobro', $c->venta_id) }}" class="enlace" wire:navigate>#{{ $c->venta_id }}</a></td>
                            <td class="{{ $c->estaVencida() ? 'font-bold text-red-700' : '' }}">@fecha($c->vence) @if($c->estaVencida()) <span class="text-xs">(vencida)</span> @endif</td>
                            <td class="text-right">@dinero($c->monto)</td>
                            <td class="text-right font-bold">@dinero($c->saldo())</td>
                            <td><x-estado :valor="$c->estado" /></td>
                            <td class="text-right">
                                @if ($c->estado === App\Enums\EstadoCuentaPorCobrar::PENDIENTE)
                                    <button wire:click="abrirAbono({{ $c->id }})" class="btn-amarillo btn-chico">Abonar</button>
                                @endif
                            </td>
                        </tr>
                        @if ($abonando === $c->id)
                            <tr>
                                <td colspan="7" class="bg-csg-amarillo-50">
                                    <form wire:submit="registrarAbono" class="flex flex-wrap items-end gap-3">
                                        <x-campo etiqueta="Método"><select wire:model="metodo" class="campo">@foreach (App\Enums\MetodoPago::opciones() as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
                                        <x-campo etiqueta="Monto (RD$)" for="monto"><input wire:model="monto" id="monto" type="number" step="0.01" class="campo"></x-campo>
                                        <button class="btn-primario">Registrar abono</button>
                                        <button type="button" wire:click="$set('abonando', null)" class="btn-secundario">Cancelar</button>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-tarjeta>
    <div class="mt-4">{{ $cuentas->links() }}</div>
</div>

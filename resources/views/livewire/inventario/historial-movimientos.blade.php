<div>
    <x-titulo subtitulo="Cada cambio de existencia deja su movimiento: positivo entra, negativo sale">Movimientos de inventario</x-titulo>
    <div class="tarjeta mb-5 grid gap-3 p-4 sm:grid-cols-4">
        <x-campo etiqueta="Tipo"><select wire:model.live="tipo" class="campo"><option value="">Todos</option>@foreach ($tipos as $v => $e)<option value="{{ $v }}">{{ $e }}</option>@endforeach</select></x-campo>
        <x-campo etiqueta="Desde"><input type="date" wire:model.live="desde" class="campo"></x-campo>
        <x-campo etiqueta="Hasta"><input type="date" wire:model.live="hasta" class="campo"></x-campo>
        <x-campo etiqueta="Buscar"><input wire:model.live.debounce.300ms="texto" class="campo" placeholder="Producto, código, nota…"></x-campo>
    </div>
    <x-tarjeta>
        @include('livewire.inventario._movimientos', ['movimientos' => $movimientos, 'conArticulo' => true])
    </x-tarjeta>
    <div class="mt-4">{{ $movimientos->links() }}</div>
</div>

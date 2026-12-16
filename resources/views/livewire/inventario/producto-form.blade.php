<div>
    <x-titulo :subtitulo="$producto ? 'Existencia actual: '.$existencia : 'Goma nueva (con medida) o repuesto (sin medida)'">
        {{ $producto ? $producto->nombreCompleto() : 'Nueva goma o repuesto' }}
        <x-slot:acciones><x-boton variante="secundario" :href="route('inventario')">← Inventario</x-boton></x-slot:acciones>
    </x-titulo>

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="guardar" class="tarjeta space-y-4 p-4 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo etiqueta="Tipo" for="tipo">
                    <select wire:model.live="tipo" id="tipo" class="campo">
                        @foreach (App\Enums\TipoProducto::opciones() as $v => $e) <option value="{{ $v }}">{{ $e }}</option> @endforeach
                    </select>
                </x-campo>
                <x-campo etiqueta="Marca" for="marca"><input wire:model="marca" id="marca" class="campo"></x-campo>
            </div>
            @if ($tipo === 'GOMA_NUEVA')
                <div class="grid grid-cols-3 gap-4">
                    <x-campo etiqueta="Ancho" for="ancho"><input wire:model.live.blur="ancho" id="ancho" inputmode="numeric" class="campo" placeholder="205"></x-campo>
                    <x-campo etiqueta="Perfil" for="perfil" ayuda="Vacío en gomas de moto"><input wire:model.live.blur="perfil" id="perfil" inputmode="numeric" class="campo" placeholder="55"></x-campo>
                    <x-campo etiqueta="Rin" for="rin"><input wire:model.live.blur="rin" id="rin" inputmode="numeric" class="campo" placeholder="16"></x-campo>
                </div>
            @endif
            <x-campo etiqueta="Descripción" for="descripcion"><input wire:model="descripcion" id="descripcion" class="campo"></x-campo>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-campo etiqueta="Costo (RD$)" for="costo"><input wire:model="costo" id="costo" type="number" step="0.01" class="campo"></x-campo>
                <x-campo etiqueta="Precio de venta (RD$)" for="precio"><input wire:model="precio" id="precio" type="number" step="0.01" class="campo"></x-campo>
                <x-campo etiqueta="Existencia mínima" for="existencia_minima"><input wire:model="existencia_minima" id="existencia_minima" type="number" class="campo"></x-campo>
            </div>
            @unless ($producto)
                <x-campo etiqueta="Existencia inicial" for="existencia_inicial" ayuda="Se registra como una entrada de inventario." class="sm:w-1/3">
                    <input wire:model="existencia_inicial" id="existencia_inicial" type="number" min="0" class="campo">
                </x-campo>
            @endunless
            <div class="flex flex-wrap gap-6 text-sm">
                <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="publicado_portal" class="rounded"> Publicar en «Encuentra tu Medida»</label>
                <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="activo" class="rounded"> Activo</label>
            </div>
            <div class="flex justify-end"><button class="btn-primario" wire:loading.attr="disabled">Guardar</button></div>
        </form>

        @if ($producto)
            <div class="space-y-6">
                <form wire:submit="registrarEntrada" class="tarjeta space-y-3 p-4">
                    <h2 class="font-bold">Registrar entrada</h2>
                    <x-campo etiqueta="Cantidad que entra" for="entrada_cantidad"><input wire:model="entrada_cantidad" id="entrada_cantidad" type="number" min="1" class="campo"></x-campo>
                    <x-campo etiqueta="Nota" for="entrada_nota"><input wire:model="entrada_nota" id="entrada_nota" class="campo" placeholder="Compra a suplidor"></x-campo>
                    <button class="btn-amarillo w-full">+ Registrar entrada</button>
                </form>
                <form wire:submit="registrarAjuste" class="tarjeta space-y-3 p-4">
                    <h2 class="font-bold">Ajuste por conteo</h2>
                    <x-campo etiqueta="Existencia contada" for="ajuste_existencia"><input wire:model="ajuste_existencia" id="ajuste_existencia" type="number" min="0" class="campo"></x-campo>
                    <x-campo etiqueta="Motivo" for="ajuste_nota"><input wire:model="ajuste_nota" id="ajuste_nota" class="campo" placeholder="Conteo físico, goma dañada…"></x-campo>
                    <button class="btn-secundario w-full">Registrar ajuste</button>
                </form>
            </div>

            <x-tarjeta titulo="Últimos movimientos" class="lg:col-span-3">
                @include('livewire.inventario._movimientos', ['movimientos' => $movimientos, 'conArticulo' => false])
            </x-tarjeta>
        @endif
    </div>
</div>

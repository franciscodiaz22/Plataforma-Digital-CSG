<div>
    <x-titulo subtitulo="El precio de cada servicio depende del tipo de vehículo. Vacío = no se ofrece para ese tipo.">Servicios y precios</x-titulo>

    <form wire:submit="guardar" class="tarjeta overflow-x-auto">
        <table class="tabla">
            <thead>
            <tr>
                <th>Servicio</th>
                @foreach ($tipos as $t) <th class="text-right">{{ $t->nombre }}</th> @endforeach
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($servicios as $s)
                <tr class="{{ $s->activo ? '' : 'opacity-50' }}">
                    <td class="font-semibold">{{ $s->nombre }}</td>
                    @foreach ($tipos as $t)
                        <td class="text-right">
                            <input wire:model="precios.{{ $s->id }}.{{ $t->id }}" type="number" step="0.01" min="0"
                                   class="campo ml-auto !w-28 text-right @error('precios.'.$s->id.'.'.$t->id) campo-error @enderror" placeholder="—">
                        </td>
                    @endforeach
                    <td class="text-right">
                        <button type="button" wire:click="alternar({{ $s->id }})" class="text-xs font-semibold {{ $s->activo ? 'text-slate-500' : 'text-csg-azul' }}">
                            {{ $s->activo ? 'Desactivar' : 'Activar' }}
                        </button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="flex justify-end border-t border-slate-100 p-4"><button class="btn-primario">Guardar precios</button></div>
    </form>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <form wire:submit="agregarServicio" class="tarjeta flex items-end gap-3 p-4">
            <x-campo etiqueta="Nuevo servicio" for="nuevoServicio" class="flex-1"><input wire:model="nuevoServicio" id="nuevoServicio" class="campo" placeholder="Rotación, Nitrógeno…"></x-campo>
            <button class="btn-secundario">Agregar</button>
        </form>
        <form wire:submit="agregarTipo" class="tarjeta flex items-end gap-3 p-4">
            <x-campo etiqueta="Nuevo tipo de vehículo" for="nuevoTipo" class="flex-1"><input wire:model="nuevoTipo" id="nuevoTipo" class="campo" placeholder="Guagua…"></x-campo>
            <button class="btn-secundario">Agregar</button>
        </form>
    </div>
</div>

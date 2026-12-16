<div x-data="lectorQr" class="space-y-3">
    <div wire:ignore>
        <div id="camara-{{ $this->getId() }}" x-ref="camara" class="mx-auto aspect-square w-full max-w-xs overflow-hidden rounded-lg bg-slate-900" x-show="activo"></div>
    </div>
    <div class="flex flex-wrap gap-2">
        <button type="button" class="btn-amarillo flex-1" x-show="!activo" @click="iniciar()">Abrir cámara</button>
        <button type="button" class="btn-secundario flex-1" x-show="activo" @click="detener()" x-cloak>Detener cámara</button>
    </div>
    <p class="text-xs text-red-600" x-show="error" x-text="error" x-cloak></p>
    <form wire:submit="buscar" class="flex gap-2">
        <input wire:model="codigo" class="campo" placeholder="O escribe el código: CSG-000101 o 101" autocomplete="off">
        <button class="btn-primario">Buscar</button>
    </form>
    @if ($mensaje) <p class="text-sm font-medium text-red-600">{{ $mensaje }}</p> @endif
</div>

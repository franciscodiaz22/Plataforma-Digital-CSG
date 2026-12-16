@php use App\Enums\EstadoGomaUsada; @endphp
<div x-data="{ lector: false }">
    <x-titulo :subtitulo="$goma ? 'Ficha de la goma usada' : 'Cada goma usada es única y lleva su etiqueta QR'">
        {{ $goma ? $goma->codigo_qr : 'Registrar goma usada' }}
        <x-slot:acciones>
            <button type="button" class="btn-amarillo" @click="lector = true">Escanear otra</button>
            <x-boton variante="secundario" :href="route('inventario')">← Inventario</x-boton>
        </x-slot:acciones>
    </x-titulo>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Ficha / formulario --}}
        <div class="lg:col-span-2">
            @if ($goma && ! $editable)
                {{-- Solo lectura: técnico, cajero, vendedor --}}
                <div class="tarjeta p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="text-4xl font-extrabold text-csg-azul">{{ $goma->medida->etiqueta() }}</div>
                            <div class="text-lg font-semibold">{{ $goma->marca }}</div>
                        </div>
                        <x-estado :valor="$goma->estado" class="!text-sm" />
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                        <div><dt class="etiqueta">Vida restante</dt><dd class="text-xl font-bold">{{ $goma->vida_restante_pct }} %</dd></div>
                        <div><dt class="etiqueta">Precio</dt><dd class="text-xl font-bold">@dinero($goma->precio)</dd></div>
                        <div><dt class="etiqueta">Ubicación</dt><dd class="text-xl font-bold">{{ $goma->ubicacion ?? '—' }}</dd></div>
                        <div><dt class="etiqueta">Ingreso</dt><dd class="text-xl font-bold">@fecha($goma->fecha_ingreso)</dd></div>
                    </dl>
                    <div class="mt-4 h-3 w-full rounded bg-slate-200"><div class="h-3 rounded bg-emerald-500" style="width: {{ $goma->vida_restante_pct }}%"></div></div>
                </div>
            @else
                <form wire:submit="guardar" class="tarjeta space-y-4 p-4">
                    <x-campo etiqueta="Código QR" for="codigo_qr" :ayuda="$goma ? 'El código no cambia: ya está en la etiqueta.' : 'Déjalo vacío para usar el siguiente: '.$siguienteCodigo">
                        <input wire:model="codigo_qr" id="codigo_qr" class="campo font-mono uppercase" placeholder="{{ $siguienteCodigo }}" @disabled($goma) maxlength="10">
                    </x-campo>
                    <div class="grid grid-cols-3 gap-4">
                        <x-campo etiqueta="Ancho" for="ancho"><input wire:model="ancho" id="ancho" inputmode="numeric" class="campo" placeholder="205"></x-campo>
                        <x-campo etiqueta="Perfil" for="perfil"><input wire:model="perfil" id="perfil" inputmode="numeric" class="campo" placeholder="55"></x-campo>
                        <x-campo etiqueta="Rin" for="rin"><input wire:model="rin" id="rin" inputmode="numeric" class="campo" placeholder="16"></x-campo>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-campo etiqueta="Marca" for="marca"><input wire:model="marca" id="marca" class="campo"></x-campo>
                        <x-campo etiqueta="Vida restante: {{ $vida_restante_pct }} %" for="vida_restante_pct">
                            <input wire:model.live="vida_restante_pct" id="vida_restante_pct" type="range" min="10" max="100" step="5" class="w-full accent-csg-azul">
                        </x-campo>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-campo etiqueta="Precio (RD$)" for="precio"><input wire:model="precio" id="precio" type="number" step="0.01" class="campo"></x-campo>
                        <x-campo etiqueta="Ubicación en el patio" for="ubicacion"><input wire:model="ubicacion" id="ubicacion" maxlength="20" class="campo" placeholder="Fila A-2"></x-campo>
                        <x-campo etiqueta="Fecha de ingreso" for="fecha_ingreso"><input wire:model="fecha_ingreso" id="fecha_ingreso" type="date" class="campo"></x-campo>
                    </div>
                    <div class="flex items-center justify-between">
                        @if ($goma) <x-estado :valor="$goma->estado" /> @else <span></span> @endif
                        <button class="btn-primario" wire:loading.attr="disabled">{{ $goma ? 'Guardar cambios' : 'Guardar y generar QR' }}</button>
                    </div>
                </form>
            @endif

            @if ($goma)
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($puedeVender && $goma->estado === EstadoGomaUsada::DISPONIBLE)
                        <button wire:click="agregarAVenta" class="btn-amarillo">Agregar a la venta</button>
                    @endif
                    @if ($venta)
                        <span class="text-sm text-slate-600">Vendida en la venta #{{ $venta->id }} del @fecha($venta->fecha).</span>
                    @endif
                </div>

                @if ($editable && in_array($goma->estado, [EstadoGomaUsada::DISPONIBLE, EstadoGomaUsada::DESCARTADA]))
                    <div class="tarjeta mt-4 flex flex-wrap items-end gap-3 p-4">
                        <x-campo etiqueta="Motivo (opcional)" class="flex-1"><input wire:model="nota_estado" class="campo" placeholder="Goma dañada, reparada…"></x-campo>
                        @if ($goma->estado === EstadoGomaUsada::DISPONIBLE)
                            <button wire:click="cambiarEstado('DESCARTADA')" wire:confirm="¿Descartar esta goma? Sale del inventario." class="btn-peligro">Descartar</button>
                        @else
                            <button wire:click="cambiarEstado('DISPONIBLE')" class="btn-secundario">Volver a disponible</button>
                        @endif
                    </div>
                @endif
            @endif
        </div>

        {{-- Etiqueta QR --}}
        @if ($goma)
            <div class="tarjeta flex flex-col items-center p-4 text-center">
                <div class="w-48 [&_svg]:h-auto [&_svg]:w-full">{!! $svg !!}</div>
                <div class="mt-2 font-mono text-lg font-bold">{{ $goma->codigo_qr }}</div>
                <div class="text-sm text-slate-500">{{ $goma->medida->etiqueta() }} · {{ $goma->marca }}</div>
                <a href="{{ route('inventario.usadas.etiqueta', $goma) }}" target="_blank" class="btn-secundario mt-3 w-full">Imprimir etiqueta</a>
            </div>
        @endif
    </div>

    @if ($goma)
        <x-tarjeta titulo="Movimientos de esta goma" class="mt-6">
            @include('livewire.inventario._movimientos', ['movimientos' => $movimientos, 'conArticulo' => false])
        </x-tarjeta>
    @endif

    <div class="fixed inset-0 z-40 flex items-end justify-center bg-black/50 p-3 sm:items-center" x-show="lector" x-cloak x-transition.opacity @keydown.escape.window="lector = false">
        <div class="tarjeta w-full max-w-sm p-4" @click.outside="lector = false">
            <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Escanear etiqueta QR</h2><button class="text-slate-500" @click="lector = false">✕</button></div>
            <livewire:inventario.lector-qr />
        </div>
    </div>
</div>

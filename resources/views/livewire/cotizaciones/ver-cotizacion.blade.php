<div>
    <x-titulo :subtitulo="'Del '.$cotizacion->fecha->format('d/m/Y').' · vence el '.$cotizacion->vence->format('d/m/Y').' · '.$cotizacion->vendedor->nombre">
        Cotización #{{ $cotizacion->id }}
        <x-slot:acciones>
            <button onclick="window.print()" class="btn-secundario">Imprimir</button>
            @if ($puedeConvertir) <x-boton variante="amarillo" :href="route('ventas.nueva', ['cotizacion' => $cotizacion->id])">Convertir en venta</x-boton> @endif
        </x-slot:acciones>
    </x-titulo>
    <div class="tarjeta p-4">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-estado :valor="$cotizacion->estado" class="!text-sm" />
            <span class="font-semibold">{{ $cotizacion->cliente?->nombre ?? 'Cliente sin registrar' }}</span>
            @if ($cotizacion->venta) <span class="text-sm text-slate-500">Convertida en la venta #{{ $cotizacion->venta->id }}</span> @endif
        </div>
        <table class="tabla">
            <thead><tr><th>Descripción</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($cotizacion->detalles as $d)
                <tr><td>{{ $d->descripcion() }}</td><td class="text-right">{{ $d->cantidad }}</td><td class="text-right">@dinero($d->precio_unitario)</td><td class="text-right font-semibold">@dinero($d->subtotal())</td></tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex justify-end border-t border-slate-200 pt-3 text-xl font-extrabold text-csg-azul">Total: @dinero($cotizacion->total())</div>
        @if ($pct > 0) <p class="mt-1 text-right text-sm text-slate-500">Cliente de flota: se aplica {{ (float) $pct }} % de descuento en gomas y repuestos al facturar.</p> @endif
    </div>
</div>

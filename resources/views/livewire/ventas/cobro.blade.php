@php use App\Enums\EstadoVenta; use App\Enums\CondicionVenta; @endphp
<div @if ($esperandoEcf) wire:poll.5s @endif>
    <x-titulo :subtitulo="'Venta del '.$venta->fecha->format('d/m/Y h:i a').' · Cajero: '.$venta->cajero->nombre">
        Venta #{{ $venta->id }}
        <x-slot:acciones>
            <button onclick="window.print()" class="btn-secundario">Imprimir</button>
            <x-boton variante="secundario" :href="route('ventas')">Ventas</x-boton>
            <x-boton variante="amarillo" :href="route('ventas.nueva')">+ Nueva venta</x-boton>
        </x-slot:acciones>
    </x-titulo>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            <x-tarjeta>
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <x-estado :valor="$venta->estado" class="!text-sm" />
                    <x-estado :valor="$venta->condicion" class="!text-sm" />
                    <span class="text-sm text-slate-600">{{ $venta->cliente?->nombre ?? 'Consumidor final' }}</span>
                    @if ($venta->vehiculo) <span class="text-sm text-slate-500">· {{ $venta->vehiculo->etiqueta() }}</span> @endif
                    @if ($venta->tecnico) <span class="text-sm text-slate-500">· Técnico: {{ $venta->tecnico->nombre }}</span> @endif
                </div>
                <div class="-mx-4 overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th>Descripción</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Desc.</th><th class="text-right">Subtotal</th></tr></thead>
                        <tbody>
                        @foreach ($venta->detalles as $d)
                            <tr>
                                <td>{{ $d->descripcion() }}</td>
                                <td class="text-right">{{ $d->cantidad }}</td>
                                <td class="text-right">@dinero($d->precio_unitario)</td>
                                <td class="text-right">{{ $d->descuento > 0 ? '− '.\App\Support\Formato::dinero($d->descuento) : '' }}</td>
                                <td class="text-right font-semibold">@dinero($d->subtotal())</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="mt-4 space-y-1 border-t border-slate-200 pt-3 text-sm">
                    <div class="flex justify-between text-xl font-extrabold text-csg-azul"><dt>Total</dt><dd>@dinero($total)</dd></div>
                    <div class="flex justify-between"><dt>Pagado</dt><dd>@dinero($pagado)</dd></div>
                    <div class="flex justify-between font-bold {{ $saldo > 0 ? 'text-red-700' : 'text-emerald-700' }}"><dt>Saldo</dt><dd>@dinero($saldo)</dd></div>
                </dl>
            </x-tarjeta>

            <x-tarjeta titulo="Pagos">
                @if ($venta->pagos->isEmpty())
                    <x-vacio>Sin pagos todavía.</x-vacio>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($venta->pagos as $p)
                            <li class="flex justify-between py-2"><span><x-estado :valor="$p->metodo" /> <span class="ml-2 text-slate-500">@fecha($p->fecha, true)</span></span><span class="font-semibold">@dinero($p->monto)</span></li>
                        @endforeach
                    </ul>
                @endif
                @if ($venta->cuentaPorCobrar)
                    <div class="mt-3 rounded-lg bg-csg-azul-50 p-3 text-sm">
                        Cuenta por cobrar de @dinero($venta->cuentaPorCobrar->monto), vence el @fecha($venta->cuentaPorCobrar->vence)
                        · <x-estado :valor="$venta->cuentaPorCobrar->estado" />
                    </div>
                @endif
            </x-tarjeta>
        </div>

        <div class="no-imprimir space-y-6 lg:col-span-2">
            @if ($abierta && $saldo > 0)
                <form wire:submit="registrarPago" class="tarjeta space-y-3 p-4">
                    <h2 class="font-bold">{{ $venta->cuentaPorCobrar ? 'Registrar abono' : 'Registrar pago' }}</h2>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (App\Enums\MetodoPago::opciones() as $v => $e)
                            <button type="button" wire:click="$set('metodo', '{{ $v }}')" class="rounded-lg border px-2 py-2 text-sm font-semibold {{ $metodo === $v ? 'border-csg-azul bg-csg-azul text-white' : 'border-slate-300 bg-white' }}">{{ $e }}</button>
                        @endforeach
                    </div>
                    <x-campo :etiqueta="$metodo === 'EFECTIVO' ? 'Recibido (RD$)' : 'Monto (RD$)'" for="monto">
                        <input wire:model="monto" id="monto" type="number" step="0.01" min="0" class="campo text-lg font-bold">
                    </x-campo>
                    <button class="btn-amarillo w-full !py-3 text-base" wire:loading.attr="disabled">Registrar</button>
                    @if ($venta->condicion === CondicionVenta::CREDITO && ! $venta->cuentaPorCobrar)
                        <p class="text-xs text-slate-500">Venta a crédito: registra el abono inicial (si hay) y luego envía el resto a crédito.</p>
                    @endif
                </form>
            @endif

            @if ($devuelta)
                <div class="tarjeta border-csg-amarillo bg-csg-amarillo-50 p-4 text-center">
                    <div class="text-xs font-semibold tracking-wide uppercase">Devuelta</div>
                    <div class="text-3xl font-extrabold text-csg-azul">@dinero($devuelta)</div>
                </div>
            @endif

            @if ($puedeCredito)
                <div class="tarjeta space-y-2 p-4">
                    <h2 class="font-bold">Venta a crédito</h2>
                    <p class="text-sm text-slate-600">Envía @dinero($saldo) a cuentas por cobrar de {{ $venta->cliente->nombre }} ({{ $venta->cliente->planFlota?->dias_credito }} días).</p>
                    <button wire:click="enviarACredito" class="btn-primario w-full">Enviar a crédito</button>
                </div>
            @endif

            <div class="tarjeta space-y-3 p-4">
                <h2 class="font-bold">Comprobante fiscal electrónico</h2>
                @if ($ecf)
                    <dl class="grid grid-cols-2 gap-2 text-sm">
                        <dt class="text-slate-500">Tipo</dt><dd>{{ $ecf->tipo_ecf->etiqueta() }}</dd>
                        <dt class="text-slate-500">e-NCF</dt><dd class="font-mono font-bold">{{ $ecf->encf }}</dd>
                        <dt class="text-slate-500">Estado</dt><dd><x-estado :valor="$ecf->estado" /></dd>
                        <dt class="text-slate-500">Intentos</dt><dd>{{ $ecf->intentos }}</dd>
                        <dt class="text-slate-500">Track ID</dt><dd class="font-mono text-xs">{{ $ecf->track_id ?? '—' }}</dd>
                    </dl>
                    @if ($esperandoEcf) <p class="text-xs text-slate-500">Se envía por la cola; esta pantalla se actualiza sola. La caja puede seguir trabajando.</p> @endif
                @else
                    <x-campo etiqueta="Tipo de e-CF">
                        <select wire:model="tipo_ecf" class="campo">
                            <option value="E32">Consumo (E32)</option>
                            <option value="E31" @disabled(! $venta->cliente?->rnc_cedula)>Crédito fiscal (E31){{ $venta->cliente?->rnc_cedula ? '' : ' · requiere RNC' }}</option>
                        </select>
                    </x-campo>
                    @if ($venta->estado === EstadoVenta::PAGADA || $venta->cuentaPorCobrar)
                        <button wire:click="emitirEcf" class="btn-primario w-full">Emitir e-CF</button>
                    @else
                        <p class="text-xs text-slate-500">Se emite solo al completar el pago o al enviar la venta a crédito.</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

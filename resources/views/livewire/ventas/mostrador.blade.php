<div>
    <x-titulo :subtitulo="$modo === 'venta' ? 'Mostrador · venta y cobro' : 'Cotización para el cliente'">
        {{ $modo === 'venta' ? 'Nueva venta' : 'Nueva cotización' }}
        @if ($cotizacion_id) <x-estado color="amarillo" texto="Desde cotización #{{ $cotizacion_id }}" class="ml-2 align-middle" /> @endif
    </x-titulo>

    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Columna izquierda: cliente + artículos --}}
        <div class="space-y-6 xl:col-span-3">
            {{-- Cotizaciones abiertas para convertir --}}
            @if ($cotizacionesAbiertas->isNotEmpty() && empty($lineas))
                <x-tarjeta titulo="Convertir una cotización abierta">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($cotizacionesAbiertas as $c)
                            <button wire:click="cargarCotizacion({{ $c->id }})" class="btn-secundario btn-chico">#{{ $c->id }} · {{ $c->cliente?->nombre ?? 'Sin registrar' }}</button>
                        @endforeach
                    </div>
                </x-tarjeta>
            @endif

            {{-- Cliente --}}
            <x-tarjeta titulo="Cliente (opcional)">
                @if ($cliente)
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="text-lg font-bold">{{ $cliente->nombre }}</div>
                            <div class="text-sm text-slate-500">{{ $cliente->telefono }} @if($cliente->rnc_cedula) · RNC {{ $cliente->rnc_cedula }} @endif</div>
                            @if ($pct > 0) <x-estado color="amarillo" texto="Plan de flota · {{ (float) $pct }} % de descuento en gomas y repuestos" class="mt-1" /> @endif
                        </div>
                        @unless ($cotizacion_id) <button wire:click="quitarCliente" class="text-sm font-semibold text-slate-500 hover:text-red-600">Quitar</button> @endunless
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <x-campo etiqueta="Vehículo">
                            <select wire:model.live="vehiculo_id" class="campo">
                                <option value="">Sin vehículo</option>
                                @foreach ($cliente->vehiculos as $v) <option value="{{ $v->id }}">{{ $v->placa }} · {{ $v->marca }} {{ $v->modelo }} ({{ $v->tipoVehiculo->nombre }})</option> @endforeach
                            </select>
                        </x-campo>
                    </div>
                @else
                    <div class="relative">
                        <input wire:model.live.debounce.300ms="buscarCliente" class="campo" placeholder="Nombre, teléfono o RNC… (vacío = consumidor final)">
                        @if ($clientes->isNotEmpty())
                            <ul class="absolute z-10 mt-1 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                                @foreach ($clientes as $c)
                                    <li><button wire:click="seleccionarCliente({{ $c->id }})" class="w-full px-3 py-2 text-left text-sm hover:bg-csg-azul-50">
                                        <span class="font-semibold">{{ $c->nombre }}</span> <span class="text-slate-500">· {{ $c->telefono }} {{ $c->rnc_cedula }}</span>
                                    </button></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
                <div class="mt-3 sm:w-1/2">
                    <x-campo etiqueta="Tipo de vehículo (precio de servicios)">
                        <select wire:model.live="tipo_vehiculo_id" class="campo" @disabled($vehiculo_id)>
                            <option value="">—</option>
                            @foreach ($tipos as $t) <option value="{{ $t->id }}">{{ $t->nombre }}</option> @endforeach
                        </select>
                    </x-campo>
                </div>
            </x-tarjeta>

            {{-- Artículos --}}
            <x-tarjeta>
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    @foreach (['productos' => 'Gomas nuevas y repuestos', 'usadas' => 'Gomas usadas', 'servicios' => 'Servicios'] as $valor => $texto)
                        <button wire:click="$set('pestana', '{{ $valor }}')" class="rounded-full px-3 py-1 text-sm font-semibold {{ $pestana === $valor ? 'bg-csg-azul text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $texto }}</button>
                    @endforeach
                </div>
                <input wire:model.live.debounce.250ms="buscarArticulo" class="campo mb-3" placeholder="{{ $pestana === 'servicios' ? 'Buscar servicio…' : 'Medida (205/55R16), marca o descripción…' }}">

                <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto" wire:loading.class="opacity-60">
                    @forelse ($articulos as $a)
                        @if ($pestana === 'productos')
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div>
                                    <div class="font-semibold">@if($a->medida)<span class="text-csg-azul">{{ $a->medida->etiqueta() }}</span> · @endif{{ $a->nombreCompleto() }}</div>
                                    <div class="text-xs {{ $a->estaBajoMinimo() ? 'font-semibold text-red-600' : 'text-slate-500' }}">Existencia: {{ $a->existencia }}</div>
                                </div>
                                <div class="flex items-center gap-3"><span class="font-semibold">@dinero($a->precio)</span><button wire:click="agregarProducto({{ $a->id }})" class="btn-amarillo btn-chico">Agregar</button></div>
                            </li>
                        @elseif ($pestana === 'usadas')
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div>
                                    <div class="font-semibold"><span class="text-csg-azul">{{ $a->medida->etiqueta() }}</span> · {{ $a->marca }} · {{ $a->vida_restante_pct }} %</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $a->codigo_qr }} · {{ $a->ubicacion }}</div>
                                </div>
                                <div class="flex items-center gap-3"><span class="font-semibold">@dinero($a->precio)</span><button wire:click="agregarUsada({{ $a->id }})" class="btn-amarillo btn-chico">Agregar</button></div>
                            </li>
                        @else
                            @php $ps = $preciosServicio[$a->id] ?? null; @endphp
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div class="font-semibold">{{ $a->nombre }}</div>
                                <div class="flex items-center gap-3">
                                    <span class="font-semibold">{{ $ps !== null ? \App\Support\Formato::dinero($ps) : 'Sin precio para este tipo' }}</span>
                                    <button wire:click="agregarServicio({{ $a->id }})" class="btn-amarillo btn-chico" @disabled($ps === null)>Agregar</button>
                                </div>
                            </li>
                        @endif
                    @empty
                        <li><x-vacio>Nada que mostrar con esa búsqueda.</x-vacio></li>
                    @endforelse
                </ul>
            </x-tarjeta>
        </div>

        {{-- Columna derecha: líneas y total --}}
        <div class="xl:col-span-2">
            <div class="tarjeta sticky top-20 p-4">
                <h2 class="mb-3 font-bold">Detalle</h2>
                @if ($calculadas->isEmpty())
                    <x-vacio>Agrega gomas, repuestos o servicios.</x-vacio>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($calculadas as $i => $l)
                            <li class="py-2" wire:key="linea-{{ $l['tipo'] }}-{{ $l['id'] }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-sm font-semibold">{{ $l['descripcion'] }}</div>
                                    <button wire:click="quitarLinea({{ $i }})" class="text-slate-400 hover:text-red-600" title="Quitar">✕</button>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-2 text-sm">
                                    <div class="flex items-center gap-2">
                                        @if ($l['tipo'] === 'usada')
                                            <span class="text-slate-500">1 ×</span>
                                        @else
                                            <input type="number" min="1" wire:model.live.debounce.400ms="lineas.{{ $i }}.cantidad" class="campo !w-16 !py-1 text-center">
                                            <span class="text-slate-500">×</span>
                                        @endif
                                        <span>@dinero($l['precio_unitario'])</span>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold">@dinero($l['subtotal'])</div>
                                        @if ($l['descuento'] > 0) <div class="text-xs text-emerald-700">− @dinero($l['descuento']) flota</div> @endif
                                    </div>
                                </div>
                                @if ($modo === 'venta' && $l['tipo'] === 'producto' && $l['existencia'] !== null && $l['cantidad'] > $l['existencia'])
                                    <div class="mt-1 text-xs font-semibold text-red-600">Solo hay {{ $l['existencia'] }} en existencia.</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <dl class="mt-3 space-y-1 border-t border-slate-200 pt-3 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd>@dinero($bruto)</dd></div>
                    @if ($descuento > 0) <div class="flex justify-between text-emerald-700"><dt>Descuento de flota</dt><dd>− @dinero($descuento)</dd></div> @endif
                    <div class="flex justify-between text-xl font-extrabold text-csg-azul"><dt>Total</dt><dd>@dinero($total)</dd></div>
                    @if ($modo === 'cotizacion' && $pct > 0)
                        <p class="text-xs text-slate-500">El descuento de flota ({{ (float) $pct }} %) se aplica al facturar.</p>
                    @endif
                </dl>

                @if ($modo === 'venta')
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <x-campo etiqueta="Técnico" for="tecnico_id">
                            <select wire:model="tecnico_id" id="tecnico_id" class="campo"><option value="">—</option>@foreach ($tecnicos as $t)<option value="{{ $t->id }}">{{ $t->nombre }}</option>@endforeach</select>
                        </x-campo>
                        <x-campo etiqueta="Condición" for="condicion">
                            <select wire:model.live="condicion" id="condicion" class="campo">
                                <option value="CONTADO">Contado</option>
                                <option value="CREDITO" @disabled(! $puedeCredito)>Crédito {{ $puedeCredito ? '' : '(sin plan de flota)' }}</option>
                            </select>
                        </x-campo>
                    </div>
                    @if ($condicion === 'CREDITO')
                        <p class="mt-2 text-xs {{ $total > $creditoDisponible ? 'font-semibold text-red-600' : 'text-slate-500' }}">Crédito disponible: @dinero($creditoDisponible)</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($cotizacion_id) <button wire:click="soltarCotizacion" class="btn-secundario">Soltar cotización</button> @endif
                        <button wire:click="cobrar" wire:loading.attr="disabled" class="btn-amarillo flex-1 !py-3 text-base" @disabled($calculadas->isEmpty())>Cobrar @dinero($total)</button>
                    </div>
                @else
                    <div class="mt-4 grid gap-3">
                        <x-campo etiqueta="Vence" for="vence"><input type="date" wire:model="vence" id="vence" class="campo"></x-campo>
                        <button wire:click="guardarCotizacion" wire:loading.attr="disabled" class="btn-primario !py-3 text-base" @disabled($calculadas->isEmpty())>Guardar cotización</button>
                        <p class="text-xs text-slate-500">Las gomas usadas de la cotización quedan reservadas hasta que se venda o venza.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

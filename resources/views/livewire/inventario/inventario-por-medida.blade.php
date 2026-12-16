<div x-data="{ lector: false }">
    <x-titulo subtitulo="Busca por ancho, perfil y rin. Ej.: 205 / 55 / 16">
        Inventario por medida
        <x-slot:acciones>
            <button type="button" class="btn-amarillo" @click="lector = true">Escanear QR</button>
            @can('create', App\Models\Producto::class)
                <x-boton variante="secundario" :href="route('inventario.productos.nuevo')">+ Goma nueva o repuesto</x-boton>
            @endcan
            @can('create', App\Models\GomaUsada::class)
                <x-boton :href="route('inventario.usadas.nueva')">+ Goma usada</x-boton>
            @endcan
        </x-slot:acciones>
    </x-titulo>

    {{-- Buscador --}}
    <div class="tarjeta mb-5 p-4">
        <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
            <x-campo etiqueta="Ancho"><input wire:model.live.debounce.250ms="ancho" inputmode="numeric" class="campo text-lg font-bold" placeholder="205"></x-campo>
            <x-campo etiqueta="Perfil"><input wire:model.live.debounce.250ms="perfil" inputmode="numeric" class="campo text-lg font-bold" placeholder="55"></x-campo>
            <x-campo etiqueta="Rin"><input wire:model.live.debounce.250ms="rin" inputmode="numeric" class="campo text-lg font-bold" placeholder="16"></x-campo>
            <x-campo etiqueta="Marca, código o texto" class="col-span-3"><input wire:model.live.debounce.300ms="texto" class="campo" placeholder="Michelin, CSG-000101, válvula…"></x-campo>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
            @foreach (['todas' => 'Todas', 'nueva' => 'Nuevas', 'usada' => 'Usadas', 'repuesto' => 'Repuestos'] as $valor => $texto)
                <button type="button" wire:click="$set('condicion', '{{ $valor }}')"
                        class="rounded-full px-3 py-1 font-semibold {{ $condicion === $valor ? 'bg-csg-azul text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $texto }}</button>
            @endforeach
            <label class="ml-2 inline-flex items-center gap-2"><input type="checkbox" wire:model.live="soloBajoMinimo" class="rounded"> Solo bajo el mínimo</label>
            <button type="button" wire:click="limpiar" class="ml-auto text-xs font-semibold text-slate-500 hover:text-csg-azul">Limpiar</button>
        </div>
    </div>

    <div class="space-y-6" wire:loading.class="opacity-60">
        @if ($condicion !== 'usada')
            <x-tarjeta titulo="Gomas nuevas y repuestos ({{ $productos->count() }})">
                @if ($productos->isEmpty())
                    <x-vacio>No hay productos con esos filtros.</x-vacio>
                @else
                    <div class="-mx-4 -my-4 overflow-x-auto">
                        <table class="tabla">
                            <thead><tr><th>Medida</th><th>Descripción</th><th>Tipo</th><th class="text-right">Precio</th><th class="text-right">Existencia</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($productos as $p)
                                @php $bajo = $p->estaBajoMinimo(); @endphp
                                <tr class="{{ $bajo ? 'bg-red-50' : '' }} {{ $p->activo ? '' : 'opacity-50' }}">
                                    <td class="font-bold text-csg-azul">{{ $p->medida?->etiqueta() ?? '—' }}</td>
                                    <td>{{ $p->nombreCompleto() }} @unless($p->activo) <x-estado texto="Inactivo" color="gris" /> @endunless
                                        @unless($p->publicado_portal) <span class="text-xs text-slate-400">(no sale en el portal)</span> @endunless</td>
                                    <td><x-estado :valor="$p->tipo" /></td>
                                    <td class="text-right">@dinero($p->precio)</td>
                                    <td class="text-right font-bold {{ $bajo ? 'text-red-700' : '' }}">
                                        {{ $p->existencia }}
                                        @if ($bajo) <div class="text-xs font-semibold text-red-600">Bajo el mínimo ({{ $p->existencia_minima }})</div> @endif
                                    </td>
                                    <td class="text-right">
                                        @can('update', $p) <a href="{{ route('inventario.productos.editar', $p) }}" class="enlace text-xs" wire:navigate>Editar / entrada</a> @endcan
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-tarjeta>
        @endif

        @if (in_array($condicion, ['todas', 'usada']) && ! $soloBajoMinimo)
            <x-tarjeta titulo="Gomas usadas ({{ $usadas->count() }})">
                <x-slot:acciones>
                    <select wire:model.live="estadoUsada" class="campo !w-auto !py-1 text-xs">
                        <option value="todas">Todos los estados</option>
                        @foreach ($estados as $valor => $etiqueta) <option value="{{ $valor }}">{{ $etiqueta }}</option> @endforeach
                    </select>
                </x-slot:acciones>
                @if ($usadas->isEmpty())
                    <x-vacio>No hay gomas usadas con esos filtros.</x-vacio>
                @else
                    <div class="-mx-4 -my-4 overflow-x-auto">
                        <table class="tabla">
                            <thead><tr><th>Código</th><th>Medida</th><th>Marca</th><th>Vida</th><th class="text-right">Precio</th><th>Ubicación</th><th>Estado</th></tr></thead>
                            <tbody>
                            @foreach ($usadas as $g)
                                <tr>
                                    <td><a href="{{ route('inventario.usadas.ver', $g) }}" class="enlace font-mono" wire:navigate>{{ $g->codigo_qr }}</a></td>
                                    <td class="font-bold text-csg-azul">{{ $g->medida->etiqueta() }}</td>
                                    <td>{{ $g->marca }}</td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 w-16 rounded bg-slate-200"><div class="h-2 rounded {{ $g->vida_restante_pct >= 50 ? 'bg-emerald-500' : ($g->vida_restante_pct >= 30 ? 'bg-amber-400' : 'bg-red-500') }}" style="width: {{ $g->vida_restante_pct }}%"></div></div>
                                            <span class="text-xs">{{ $g->vida_restante_pct }} %</span>
                                        </div>
                                    </td>
                                    <td class="text-right">@dinero($g->precio)</td>
                                    <td>{{ $g->ubicacion }}</td>
                                    <td><x-estado :valor="$g->estado" /></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-tarjeta>
        @endif
    </div>

    {{-- Modal del lector de QR --}}
    <div class="fixed inset-0 z-40 flex items-end justify-center bg-black/50 p-3 sm:items-center" x-show="lector" x-cloak x-transition.opacity @keydown.escape.window="lector = false">
        <div class="tarjeta w-full max-w-sm p-4" @click.outside="lector = false">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold">Escanear etiqueta QR</h2>
                <button class="text-slate-500" @click="lector = false">✕</button>
            </div>
            <livewire:inventario.lector-qr />
        </div>
    </div>
</div>

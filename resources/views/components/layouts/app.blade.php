@php
    use App\Enums\Rol;
    $usuario = auth()->user();
    $menu = [
        ['Panel del día', 'panel', 'panel', null],
        ['Inventario', 'inventario', 'inventario*', null],
        ['Movimientos', 'inventario.movimientos', 'inventario.movimientos', [Rol::ALMACEN]],
        ['Nueva venta', 'ventas.nueva', 'ventas.nueva', [Rol::CAJERO]],
        ['Ventas', 'ventas', 'ventas', [Rol::CAJERO]],
        ['Nueva cotización', 'cotizaciones.nueva', 'cotizaciones.nueva', [Rol::VENDEDOR]],
        ['Cotizaciones', 'cotizaciones', 'cotizaciones', [Rol::VENDEDOR]],
        ['Clientes y flota', 'clientes', 'clientes*', [Rol::CAJERO, Rol::VENDEDOR]],
        ['Cuentas por cobrar', 'cxc', 'cxc', [Rol::CAJERO]],
        ['Facturación e-CF', 'ecf', 'ecf', [Rol::CAJERO]],
        ['Servicios y precios', 'servicios', 'servicios', []],
        ['Usuarios', 'usuarios', 'usuarios', []],
    ];
    $visible = fn ($roles) => $roles === null || $usuario->esGerencia() || in_array($usuario->rol, $roles, true);
    $avisosIniciales = collect(['exito', 'error'])
        ->filter(fn ($t) => session()->has($t))
        ->map(fn ($t) => ['tipo' => $t, 'mensaje' => session($t)])
        ->values();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0A0A82">
    <title>{{ isset($title) ? $title.' · ' : '' }}CSG Gestión</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased" x-data="{ menu: false }">

    {{-- Barra superior: usuario, rol, salir --}}
    <header class="no-imprimir sticky top-0 z-30 flex h-14 items-center gap-3 bg-csg-azul px-3 text-white shadow md:px-5">
        <button type="button" class="rounded p-2 hover:bg-white/10 md:hidden" @click="menu = !menu" aria-label="Abrir menú">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <a href="{{ route('panel') }}" class="flex items-center gap-2" wire:navigate>
            <span class="rounded-md bg-csg-amarillo px-2 py-0.5 text-sm font-extrabold tracking-tight text-csg-azul">CSG</span>
            <span class="font-bold tracking-tight">Gestión</span>
        </a>
        <div class="ml-auto flex items-center gap-3 text-sm">
            <div class="hidden text-right leading-tight sm:block">
                <div class="font-semibold">{{ $usuario->nombre }}</div>
                <div class="text-xs text-white/70">{{ $usuario->rol->etiqueta() }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-white/30 px-3 py-1.5 text-xs font-semibold hover:bg-white/10">Salir</button>
            </form>
        </div>
    </header>

    <div class="flex">
        {{-- Menú lateral (plegable en el teléfono) --}}
        <div class="no-imprimir fixed inset-0 z-20 bg-black/40 md:hidden" x-show="menu" x-transition.opacity @click="menu = false" x-cloak></div>
        <nav class="no-imprimir fixed inset-y-0 left-0 z-20 w-64 -translate-x-full overflow-y-auto border-r border-slate-200 bg-white pt-16 transition-transform md:sticky md:top-14 md:h-[calc(100vh-3.5rem)] md:translate-x-0 md:pt-3"
             :class="menu && '!translate-x-0'">
            <ul class="space-y-0.5 px-3 pb-6">
                @foreach ($menu as [$texto, $ruta, $patron, $roles])
                    @if ($visible($roles) && \Illuminate\Support\Facades\Route::has($ruta))
                        @php $activo = request()->routeIs($patron); @endphp
                        <li>
                            <a href="{{ route($ruta) }}" wire:navigate
                               class="block rounded-lg px-3 py-2 text-sm font-medium {{ $activo ? 'bg-csg-azul text-white' : 'text-slate-700 hover:bg-csg-azul-50' }}">
                                {{ $texto }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <main class="min-w-0 flex-1 p-3 md:p-6">
            {{ $slot }}
        </main>
    </div>

    {{-- Avisos --}}
    <div class="no-imprimir pointer-events-none fixed right-3 bottom-3 z-50 flex w-[22rem] max-w-[calc(100vw-1.5rem)] flex-col gap-2"
         x-data="avisos(@js($avisosIniciales))" @aviso.window="agregar($event.detail)">
        <template x-for="a in lista" :key="a.id">
            <div class="pointer-events-auto flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium shadow-lg"
                 :class="a.tipo === 'error' ? 'bg-red-600 text-white' : 'bg-csg-azul text-white'" x-transition>
                <span class="flex-1" x-text="a.mensaje"></span>
                <button class="opacity-70 hover:opacity-100" @click="quitar(a.id)">✕</button>
            </div>
        </template>
    </div>

    @livewireScriptConfig
</body>
</html>

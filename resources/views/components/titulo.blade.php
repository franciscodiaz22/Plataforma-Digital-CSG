@props(['subtitulo' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-csg-azul">{{ $slot }}</h1>
        @if ($subtitulo) <p class="text-sm text-slate-500">{{ $subtitulo }}</p> @endif
    </div>
    @isset($acciones) <div class="no-imprimir flex flex-wrap gap-2">{{ $acciones }}</div> @endisset
</div>

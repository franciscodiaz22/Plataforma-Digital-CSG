@props(['titulo' => null, 'acciones' => null])
<section {{ $attributes->merge(['class' => 'tarjeta']) }}>
    @if ($titulo || $acciones)
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <h2 class="font-bold text-slate-800">{{ $titulo }}</h2>
            @if ($acciones) <div class="flex flex-wrap gap-2">{{ $acciones }}</div> @endif
        </header>
    @endif
    <div class="p-4">{{ $slot }}</div>
</section>

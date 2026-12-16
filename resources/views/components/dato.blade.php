@props(['etiqueta', 'alerta' => false])
{{-- Tarjeta de cifra del panel --}}
<div {{ $attributes->merge(['class' => 'tarjeta p-4 '.($alerta ? 'border-red-300 bg-red-50' : '')]) }}>
    <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $etiqueta }}</div>
    <div class="mt-1 text-2xl font-extrabold {{ $alerta ? 'text-red-700' : 'text-csg-azul' }}">{{ $slot }}</div>
</div>

@props(['valor' => null, 'texto' => null, 'color' => null])
{{-- Indicador de estado: recibe un enum (con etiqueta() y color()) o texto + color --}}
@php
    $texto ??= $valor?->etiqueta();
    $color ??= $valor?->color() ?? 'gris';
    $clases = [
        'verde' => 'bg-emerald-100 text-emerald-800',
        'azul' => 'bg-csg-azul-50 text-csg-azul',
        'amarillo' => 'bg-csg-amarillo-50 text-amber-800 ring-1 ring-csg-amarillo',
        'rojo' => 'bg-red-100 text-red-700',
        'gris' => 'bg-slate-100 text-slate-600',
    ][$color] ?? 'bg-slate-100 text-slate-600';
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold whitespace-nowrap $clases"]) }}>{{ $texto }}</span>

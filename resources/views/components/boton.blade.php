@props(['variante' => 'primario', 'href' => null])
{{-- Botón primario / amarillo / secundario / peligro; con href es un enlace --}}
@if ($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => "btn-$variante"]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => "btn-$variante"]) }}>{{ $slot }}</button>
@endif

@props(['etiqueta' => null, 'for' => null, 'ayuda' => null])
{{-- Campo con etiqueta y mensaje de validación --}}
<div {{ $attributes }}>
    @if ($etiqueta)
        <label @if($for) for="{{ $for }}" @endif class="etiqueta">{{ $etiqueta }}</label>
    @endif
    {{ $slot }}
    @if ($ayuda)
        <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
    @endif
    @if ($for)
        @error($for) <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    @endif
</div>

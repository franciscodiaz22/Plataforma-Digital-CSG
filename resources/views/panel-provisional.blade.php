<x-layouts.app title="Panel del día">
    <x-titulo subtitulo="{{ auth()->user()->rol->etiqueta() }}">Hola, {{ \Illuminate\Support\Str::before(auth()->user()->nombre, ' ') }}</x-titulo>
    <x-vacio>El panel del día por rol llega con el módulo M9. Usa el menú para entrar a los módulos disponibles.</x-vacio>
</x-layouts.app>

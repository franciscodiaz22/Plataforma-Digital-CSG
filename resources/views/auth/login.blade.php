<x-layouts.guest title="Iniciar sesión">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-white">
            <div class="inline-block rounded-lg bg-csg-amarillo px-3 py-1 text-2xl font-extrabold text-csg-azul">CSG</div>
            <h1 class="mt-3 text-2xl font-bold">CSG Gestión</h1>
            <p class="text-sm text-white/70">Chino Super Gomas</p>
        </div>
        <form method="POST" action="{{ url('/login') }}" class="tarjeta space-y-4 p-6">
            @csrf
            <x-campo etiqueta="Correo" for="email">
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="campo @error('email') campo-error @enderror">
            </x-campo>
            <x-campo etiqueta="Contraseña" for="password">
                <input id="password" name="password" type="password" required autocomplete="current-password" class="campo">
            </x-campo>
            <button class="btn-primario w-full">Entrar</button>
        </form>
    </div>
</x-layouts.guest>

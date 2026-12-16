<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0A0A82">
    <title>{{ $title ?? 'Iniciar sesión' }} · CSG Gestión</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-csg-azul p-4 font-sans text-slate-800 antialiased">
    {{ $slot }}
</body>
</html>

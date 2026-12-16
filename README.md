# CSG Gestión

Sistema de gestión de **Chino Super Gomas** (Plataforma Digital CSG · Seminario de Proyecto II).
Inventario por medida con gomas usadas y QR, cotización y venta en el mostrador, cobro con e-CF por cola,
plan de flota con crédito y la API que consume el buscador «Encuentra tu Medida» del portal.

Estructura y reglas: [docs/ESTRUCTURA_CSG_Gestion.md](docs/ESTRUCTURA_CSG_Gestion.md) · esquema de referencia: [docs/csg_gestion_mysql8.sql](docs/csg_gestion_mysql8.sql).

## Stack

PHP 8 + Laravel 13 · Livewire 4 + Alpine.js · Tailwind CSS 4 · MySQL 8 · Sanctum · Pest 5.

## Puesta en marcha

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
mysql -uroot -e "CREATE DATABASE csg_gestion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE csg_gestion_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
composer dev            # servidor + cola (e-CF) + Vite
php artisan schedule:work   # en otra terminal: vencer cotizaciones y reenviar e-CF
```

Abrir http://localhost:8000. Usuarios de prueba (clave `password`):

| Rol | Correo |
|---|---|
| Gerencia | gerencia@csg.test |
| Cajero | caja@csg.test |
| Almacén | almacen@csg.test |
| Técnico | tecnico@csg.test |
| Vendedor | ventas@csg.test |

> El hash del script SQL (`$2y$12$92IX…`) no corresponde a la clave `password`; el seeder genera uno válido.

## Pruebas

```bash
php artisan test   # usa la base MySQL csg_gestion_test (CHECK, vistas e índices únicos se prueban de verdad)
```

## Comandos

| Comando | Qué hace |
|---|---|
| `php artisan csg:vencer-cotizaciones` | ABIERTA → VENCIDA si pasó `vence`, libera las gomas reservadas (diario 00:05) |
| `php artisan csg:reencolar-ecf` | Reenvía a la cola los e-CF PENDIENTE / ENVIADO (cada 5 min) |
| `php artisan csg:token-portal gerencia@csg.test` | Emite el token de solo lectura para «CSG Conector» (también desde Usuarios) |

## API del portal

```
GET /api/v1/disponibilidad?ancho=205&perfil=55&rin=16
Authorization: Bearer <token>
```

Devuelve las filas de `v_disponible_por_medida` (medida, NUEVA/USADA, marca, precio, cantidad). 60 peticiones por minuto.

## Versiones

Cada commit es una versión: la etiqueta `vX.Y.Z` y su entrada en [CHANGELOG.md](CHANGELOG.md).
Después de clonar, activen el hook una vez:

```bash
git config core.hooksPath .githooks
git config push.followTags true
```

Cada `git commit` crea la versión siguiente (v1.0.0 → v1.0.1). Con `[menor]` en el mensaje sube a v1.1.0
y con `[mayor]` a v2.0.0. `git push` sube también las etiquetas. Anoten el cambio en `CHANGELOG.md`.

## Notas

- El lector de QR usa la cámara del teléfono: el navegador solo la permite en **HTTPS** o en `localhost`.
- e-CF: `ECF_PROVEEDOR=pruebas` simula al proveedor; `ECF_SIMULAR_FALLO=true` prueba la contingencia.
- En un disco **exFAT** `composer install` falla por los archivos `._*` de macOS: instalar en un disco APFS y copiar, o trabajar en un disco APFS.

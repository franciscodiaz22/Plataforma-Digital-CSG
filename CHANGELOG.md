# Historial de versiones

Cada commit es una versión (etiqueta `vX.Y.Z`). Los módulos (M1–M10) y las historias (HU) siguen
[docs/ESTRUCTURA_CSG_Gestion.md](docs/ESTRUCTURA_CSG_Gestion.md).

## v1.0.0 · Versión 1.0: pruebas de flujo completo y documentación

Pruebas de acceso por rol (403), recorrido de todas las pantallas por rol y lectura del QR.
README con la puesta en marcha, usuarios de prueba, comandos y API. Hook de versiones para los
próximos commits.

## v0.11.0 · M9 · Panel del día por rol

P02 con vendido y cobrado hoy, e-CF pendientes, cuentas vencidas, cotizaciones abiertas, productos bajo
el mínimo y trabajos del técnico, según el rol. Reemplaza el panel provisional. (HU-12)

## v0.10.0 · M10 · API de disponibilidad para el portal

GET /api/v1/disponibilidad?ancho=&perfil=&rin= sobre v_disponible_por_medida, protegida con token de
Sanctum de solo lectura para «CSG Conector» y límite de 60 peticiones por minuto. Comando
csg:token-portal y emisión del token desde Usuarios. (HU-01)

## v0.9.0 · M8 · Cuentas por cobrar de flota

Cuentas por cobrar con saldo, vencidas resaltadas y registro de abonos; la cuenta queda SALDADA
con el último abono. (HU-10)

## v0.8.0 · M7 · Monitor de e-CF y contingencia

Monitor con pendientes, rechazados y reintentos, ventas cerradas sin e-CF, aviso de contingencia y
tarea programada que vuelve a encolar los pendientes cada 5 minutos. (HU-08)

## v0.7.0 · M4 · Clientes, vehículos y plan de flota

P08 lista y ficha del cliente con vehículos, plan de flota (descuento 0 a 30 %, límite y días de crédito,
solo gerencia), saldo pendiente, crédito disponible y anonimización de datos (Ley 172-13). (HU-09)

## v0.6.0 · M5 · M6 · Cotizaciones, venta en el mostrador y cobro

P06 mostrador en modo cotización y venta: cliente opcional, vehículo, líneas de productos, gomas usadas
y servicios, descuento de flota automático. P07 cobro con varios métodos, devuelta, venta a crédito con
cuenta por cobrar y emisión del e-CF por cola (EnviarEcfJob, proveedor de pruebas). La venta, sus líneas,
la salida de inventario y el estado de las gomas usadas van en una sola transacción. Cotizaciones que
reservan gomas usadas y vencen solas. Anulación de ventas para gerencia. (HU-05, HU-06, HU-07, HU-08)

## v0.5.0 · M3 · Servicios y precios por tipo de vehículo

P09 matriz servicio × tipo de vehículo, alta de servicios y tipos, PrecioService. (HU-11)

## v0.4.0 · M2 · Inventario por medida y gomas usadas con QR

P03 inventario con búsqueda en vivo por ancho, perfil y rin y alerta bajo el mínimo; P05 gomas nuevas
y repuestos con entradas y ajustes; P04 goma usada con código CSG-000000, etiqueta imprimible y lector
de QR con la cámara; ruta /qr/{codigo}; historial de movimientos. Todo cambio pasa por InventarioService.
(HU-02, HU-03, HU-04)

## v0.3.0 · M1 · Acceso por rol y gestión de usuarios

Inicio de sesión con correo y contraseña (P01), middleware rol:..., policies por modelo
(gerencia ve todo) y gestión de usuarios. Panel provisional mientras llega el M9.

## v0.2.0 · Base de datos: migraciones, enums, modelos y datos de prueba

21 migraciones en el orden de las llaves foráneas: 18 tablas y 2 vistas de csg_gestion_mysql8.sql,
con sus CHECK, índices únicos y nombres de restricción. Enums, modelos con sus relaciones,
seeders con los datos de prueba del script y factories para Pest.

## v0.1.0 · Proyecto base de CSG Gestión

Laravel 13 con Livewire 4, Tailwind 4 (fuente Archivo, azul #0A0A82, amarillo #FFD400), Sanctum y Pest.
Configuración de MySQL 8, zona horaria de Santo Domingo, español, layout con barra superior y menú lateral
plegable, componentes de interfaz (botón, tarjeta, campo, estado) y documentos del proyecto en docs/.

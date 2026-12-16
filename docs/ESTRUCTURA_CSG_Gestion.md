# Plataforma Digital CSG · Estructura del sistema «CSG Gestión»

Guía de arranque para construir en Antigravity IDE el sistema de gestión de **Chino Super Gomas**.
El portal público en WordPress + Elementor Pro ya existe aparte y **no forma parte de este proyecto**; este sistema solo le entrega datos por una API.

- Equipo: Plataforma Digital CSG (Francisco José Díaz Abreu y Carlos Daniel López Arno)
- Fuentes: ficha de stack de la Semana 2, script MySQL 8 de la Semana 4 (`csg_gestion_mysql8.sql`, en esta misma carpeta), mapa de navegación y fichas de la Semana 4.
- Fecha: 15 de diciembre de 2026

---

## 1. Visión y alcance

**Problema (Semana 1):** Chino Super Gomas pierde ventas porque los clientes no saben qué medidas tiene, las consultas se responden tarde y de memoria, el inventario de gomas usadas no se controla y el negocio debe empezar a facturar de forma electrónica.

**Qué resuelve CSG Gestión:**

1. Inventario por medida (ancho/perfil/rin) de gomas nuevas, repuestos y gomas usadas; cada goma usada es única y lleva su etiqueta QR.
2. Cotización y venta en el mostrador o desde el teléfono, con precios de servicio según el tipo de vehículo.
3. Cobro con varios métodos y emisión del comprobante fiscal electrónico (e-CF) por cola, con reintentos.
4. Plan de flota para empresas: descuento, límite de crédito y cuentas por cobrar.
5. API protegida para que el buscador «Encuentra tu Medida» del portal muestre existencias y precios reales.

**Fuera de este proyecto:** el portal WordPress, el complemento «CSG Conector» (PHP, vive en WordPress), las apps nativas y la tienda en línea (la ficha de stack las deja para versiones futuras).

---

## 2. Stack (ficha de la Semana 2)

| Capa | Tecnología |
|---|---|
| Lenguaje y framework | PHP 8 + Laravel (Sanctum para la API con token, colas y tareas programadas) |
| Interfaz | Blade + Livewire + Alpine.js + Tailwind CSS, diseño responsive (mostrador, tableta del patio, teléfono del técnico) |
| Base de datos | MySQL 8, InnoDB, utf8mb4. Base propia `csg_gestion`, separada de la de WordPress (Ley 172-13) |
| Servidor | VPS Linux, Nginx + PHP-FPM, HTTPS con Let's Encrypt. CSG Gestión en un subdominio |
| Pruebas | Pest, ejecutadas por GitHub Actions en cada cambio |
| Código y gestión | Git + repositorio privado en GitHub (ramas, pull requests, issues), Trello (Product Backlog, Sprint Backlog, En curso, En prueba, Terminado) |
| Herramientas | Antigravity IDE, DBeaver Community, Composer, Figma para prototipos |
| Línea gráfica | Fuente Archivo, azul `#0A0A82`, amarillo `#FFD400` |

Cada tarjeta de Trello lleva su requerimiento (RF-01 a RF-18) y su Sprint.

---

## 3. Roles y permisos

Los cinco roles salen de `usuario.rol`: `CAJERO`, `ALMACEN`, `TECNICO`, `VENDEDOR`, `GERENCIA`. El inicio de sesión es con correo y contraseña (bcrypt).

| Módulo / acción | GERENCIA | CAJERO | ALMACEN | TECNICO | VENDEDOR |
|---|:-:|:-:|:-:|:-:|:-:|
| Panel del día | ✔ (todo) | ✔ (sus ventas) | ✔ (alertas de mínimo) | ✔ (sus trabajos) | ✔ (sus cotizaciones) |
| Inventario: ver y buscar por medida | ✔ | ✔ | ✔ | ✔ | ✔ |
| Inventario: registrar entradas, gomas usadas, ajustes | ✔ | — | ✔ | — | — |
| Ficha de goma usada por QR | ✔ | ✔ | ✔ | ✔ | ✔ |
| Cotizaciones | ✔ | — | — | — | ✔ |
| Ventas y cobros | ✔ | ✔ | — | — | — |
| Emitir y reintentar e-CF | ✔ | ✔ | — | — | — |
| Clientes y vehículos | ✔ | ✔ | — | — | ✔ (consulta) |
| Plan de flota (crear, cambiar descuento y crédito) | ✔ | — | — | — | — |
| Cuentas por cobrar | ✔ | ✔ | — | — | — |
| Servicios y precios | ✔ | — | — | — | — |
| Usuarios | ✔ | — | — | — | — |
| Anular venta | ✔ | — | — | — | — |

Base: la ficha de la Semana 4 dice «Gerencia ve todo. Cajero: ventas, cobros y clientes. Almacén: inventario. Técnico: fichas de gomas y sus trabajos. Vendedor: cotizaciones». HU-09 y HU-11 dejan el plan de flota y los precios a gerencia. El detalle fino de esta tabla (por ejemplo, que el vendedor consulte clientes) es propuesta para confirmar.

Implementación: un enum `App\Enums\Rol`, un middleware `rol:GERENCIA,CAJERO` en las rutas y una Policy por modelo para las acciones.

---

## 4. Módulos

### Primera versión (seis Sprints del cronograma)

| # | Módulo | Historias | Tablas |
|---|---|---|---|
| M1 | Acceso y usuarios | inicio de sesión por rol | `usuario` |
| M2 | Inventario por medida | HU-02, HU-03, HU-04, HU-12 | `medida`, `producto`, `goma_usada`, `movimiento_inventario` |
| M3 | Servicios y precios | HU-11 | `servicio`, `precio_servicio`, `tipo_vehiculo` |
| M4 | Clientes, vehículos y plan de flota | HU-09 | `cliente`, `vehiculo`, `plan_flota` |
| M5 | Cotizaciones | HU-05 | `cotizacion`, `detalle_cotizacion` |
| M6 | Ventas y cobro | HU-06, HU-07 | `venta`, `detalle_venta`, `pago` |
| M7 | Facturación electrónica (e-CF) | HU-08 | `comprobante_ecf` |
| M8 | Crédito de flota | HU-10 | `cuenta_por_cobrar` |
| M9 | Panel y reportes | HU-12 | vistas `v_venta_total` y consultas |
| M10 | API del portal | HU-01 | vista `v_disponible_por_medida` |

Historias de usuario (fichas de la Semana 4):

- **HU-01** Como cliente, buscar en el portal «Encuentra tu Medida» si hay gomas de mi medida y su precio.
- **HU-02** Como encargado de almacén, registrar cada goma usada con su etiqueta QR, medida y vida restante.
- **HU-03** Como encargado de almacén, registrar entradas de gomas nuevas y repuestos.
- **HU-04** Como técnico, escanear el QR de una goma con el teléfono y ver su ficha y estado.
- **HU-05** Como vendedor, preparar una cotización para un cliente.
- **HU-06** Como cajero, convertir la cotización en venta y cobrarla.
- **HU-07** Como cajero, que una goma usada vendida no se pueda vender otra vez.
- **HU-08** Como cajero, emitir el e-CF de cada venta.
- **HU-09** Como gerencia, inscribir a una empresa en el plan de flota con descuento y crédito.
- **HU-10** Como cajero, vender a crédito a un cliente de flota y saber cuánto debe.
- **HU-11** Como gerencia, fijar el precio de cada servicio según el tipo de vehículo.
- **HU-12** Como gerencia, ver las ventas del día y las gomas por debajo del mínimo.

### Después (no están en el esquema actual)

Salen de la propuesta de módulos del 12 de diciembre. Cada uno necesita tablas nuevas, así que se diseñan cuando toque:

- Caja por turno: apertura, cierre y cuadre por método de pago, gastos menores.
- Compras y suplidores: entradas con costo real, cuentas por pagar, compra de gomas usadas a particulares.
- Garantías y devoluciones.
- Comisiones de técnicos.
- Recordatorios por WhatsApp (rotación, garantía, cobro).
- Citas y auxilio a domicilio.
- Varias sucursales.
- Acceso del cliente de flota a su saldo e historial.

---

## 5. Estructura de carpetas de Laravel

```
csg-gestion/
├── app/
│   ├── Enums/
│   │   ├── Rol.php                     # CAJERO, ALMACEN, TECNICO, VENDEDOR, GERENCIA
│   │   ├── TipoCliente.php             # PERSONA, EMPRESA
│   │   ├── TipoProducto.php            # GOMA_NUEVA, REPUESTO
│   │   ├── EstadoGomaUsada.php         # DISPONIBLE, RESERVADA, VENDIDA, DESCARTADA
│   │   ├── EstadoCotizacion.php        # ABIERTA, CONVERTIDA, VENCIDA
│   │   ├── CondicionVenta.php          # CONTADO, CREDITO
│   │   ├── EstadoVenta.php             # ABIERTA, PAGADA, ANULADA
│   │   ├── MetodoPago.php              # EFECTIVO, TARJETA, TRANSFERENCIA
│   │   ├── TipoEcf.php                 # E31, E32
│   │   ├── EstadoEcf.php               # PENDIENTE, ENVIADO, ACEPTADO, RECHAZADO
│   │   ├── EstadoCuentaPorCobrar.php   # PENDIENTE, SALDADA
│   │   └── TipoMovimiento.php          # ENTRADA, SALIDA, AJUSTE
│   ├── Models/
│   │   ├── Usuario.php
│   │   ├── Cliente.php
│   │   ├── PlanFlota.php
│   │   ├── TipoVehiculo.php
│   │   ├── Vehiculo.php
│   │   ├── Medida.php
│   │   ├── Producto.php
│   │   ├── GomaUsada.php
│   │   ├── Servicio.php
│   │   ├── PrecioServicio.php          # pivote servicio × tipo_vehiculo
│   │   ├── Cotizacion.php
│   │   ├── DetalleCotizacion.php
│   │   ├── Venta.php
│   │   ├── DetalleVenta.php
│   │   ├── Pago.php
│   │   ├── ComprobanteEcf.php
│   │   ├── CuentaPorCobrar.php
│   │   └── MovimientoInventario.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/LoginController.php
│   │   │   ├── Api/DisponibilidadController.php   # API del portal
│   │   │   └── QrController.php                   # /qr/{codigo} → ficha de la goma
│   │   └── Middleware/
│   │       └── VerificarRol.php
│   ├── Livewire/
│   │   ├── Panel/PanelDelDia.php                  # P02
│   │   ├── Inventario/InventarioPorMedida.php     # P03
│   │   ├── Inventario/GomaUsadaForm.php           # P04
│   │   ├── Inventario/ProductoForm.php            # P05
│   │   ├── Inventario/HistorialMovimientos.php
│   │   ├── Inventario/LectorQr.php                # componente de cámara
│   │   ├── Ventas/Mostrador.php                   # P06 cotización y venta
│   │   ├── Ventas/Cobro.php                       # P07 cobro y e-CF
│   │   ├── Ventas/ListaVentas.php
│   │   ├── Cotizaciones/ListaCotizaciones.php
│   │   ├── Clientes/ListaClientes.php             # P08
│   │   ├── Clientes/FichaCliente.php              # P08 con vehículos y plan
│   │   ├── Credito/CuentasPorCobrar.php
│   │   ├── Ecf/MonitorEcf.php
│   │   ├── Servicios/ServiciosYPrecios.php        # P09
│   │   └── Usuarios/GestionUsuarios.php
│   ├── Policies/
│   │   ├── ProductoPolicy.php
│   │   ├── GomaUsadaPolicy.php
│   │   ├── CotizacionPolicy.php
│   │   ├── VentaPolicy.php
│   │   ├── ClientePolicy.php
│   │   ├── PlanFlotaPolicy.php
│   │   ├── ServicioPolicy.php
│   │   └── UsuarioPolicy.php
│   ├── Services/
│   │   ├── InventarioService.php       # entradas, salidas, ajustes + movimiento
│   │   ├── PrecioService.php           # precio de servicio por tipo de vehículo, descuento de flota
│   │   ├── CotizacionService.php       # crear, reservar gomas usadas, convertir en venta
│   │   ├── VentaService.php            # crear, cobrar, anular (todo en transacción)
│   │   ├── CreditoService.php          # límite, vencimiento, saldo
│   │   ├── QrService.php               # siguiente código CSG-000000
│   │   └── Ecf/
│   │       ├── ProveedorEcf.php        # interfaz: enviar, consultar estado
│   │       └── ProveedorEcfPruebas.php # implementación para el ambiente de pruebas
│   ├── Jobs/
│   │   └── EnviarEcfJob.php            # cola con reintentos
│   └── Providers/AppServiceProvider.php
├── database/
│   ├── migrations/                     # ver sección 7
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── UsuarioSeeder.php
│   │   ├── TipoVehiculoSeeder.php
│   │   ├── MedidaSeeder.php
│   │   ├── ServicioSeeder.php          # servicio + precio_servicio
│   │   └── DatosPruebaSeeder.php       # clientes, flota, productos, usadas, ventas del script
│   └── factories/                      # una por modelo, para Pest
├── resources/
│   ├── css/app.css                     # Tailwind con los colores de CSG
│   ├── js/app.js                       # Alpine + lector de QR
│   └── views/
│       ├── components/layouts/app.blade.php     # barra superior + menú lateral
│       ├── components/layouts/guest.blade.php   # login
│       ├── components/                          # botón, tarjeta, campo, estado (badge)
│       ├── auth/login.blade.php                 # P01
│       └── livewire/...                         # una vista por componente
├── routes/
│   ├── web.php
│   ├── api.php
│   └── console.php                     # tareas programadas
├── tests/
│   ├── Feature/                        # flujos por módulo (Pest)
│   └── Unit/                           # servicios y reglas
└── docs/
    ├── ESTRUCTURA_CSG_Gestion.md       # este archivo
    └── csg_gestion_mysql8.sql          # script de referencia
```

Componentes de interfaz de la ficha de la Semana 4: barra superior (usuario, rol, salir), tarjeta, botón primario, campo con validación, indicador de estado, menú lateral (plegable en el teléfono) y lector de QR.

---

## 6. Modelos y relaciones

Ajustes a Laravel que vienen del esquema:

- Las tablas tienen nombre en singular y en español: cada modelo declara `protected $table = 'cliente';` (y así con todas).
- Solo `usuario` y `cliente` tienen `creado_en`, sin columna de actualización: en esos dos modelos `const CREATED_AT = 'creado_en'; const UPDATED_AT = null;`. En los demás, `public $timestamps = false;`.
- `Usuario` extiende `Authenticatable` y devuelve su clave con `getAuthPassword(): string { return $this->password_hash; }`. En `config/auth.php` el proveedor usa `App\Models\Usuario`.
- Las columnas ENUM se castean a los enums de `app/Enums`.

| Modelo (tabla) | Relaciones |
|---|---|
| `Usuario` (usuario) | hasMany `Cotizacion` (vendedor_id) · hasMany `Venta` como cajero (cajero_id) · hasMany `Venta` como técnico (tecnico_id) · hasMany `MovimientoInventario` |
| `Cliente` (cliente) | hasOne `PlanFlota` · hasMany `Vehiculo` · hasMany `Cotizacion` · hasMany `Venta` · hasMany `CuentaPorCobrar` |
| `PlanFlota` (plan_flota) | belongsTo `Cliente` (1:1, cliente_id único) |
| `TipoVehiculo` (tipo_vehiculo) | hasMany `Vehiculo` · belongsToMany `Servicio` por `precio_servicio` con `withPivot('precio')` |
| `Vehiculo` (vehiculo) | belongsTo `Cliente` · belongsTo `TipoVehiculo` · hasMany `Venta` |
| `Medida` (medida) | hasMany `Producto` · hasMany `GomaUsada` |
| `Producto` (producto) | belongsTo `Medida` (nula si es repuesto) · hasMany `DetalleVenta` · hasMany `DetalleCotizacion` · hasMany `MovimientoInventario` |
| `GomaUsada` (goma_usada) | belongsTo `Medida` · hasOne `DetalleVenta` (goma_usada_id único) · hasMany `DetalleCotizacion` · hasMany `MovimientoInventario` |
| `Servicio` (servicio) | belongsToMany `TipoVehiculo` por `precio_servicio` con `withPivot('precio')` |
| `PrecioServicio` (precio_servicio) | Pivote con llave compuesta (servicio_id, tipo_vehiculo_id); extiende `Pivot`, `$incrementing = false` |
| `Cotizacion` (cotizacion) | belongsTo `Cliente` (opcional) · belongsTo `Usuario` como vendedor · hasMany `DetalleCotizacion` · hasOne `Venta` |
| `DetalleCotizacion` (detalle_cotizacion) | belongsTo `Cotizacion` · belongsTo `Producto` / `GomaUsada` / `Servicio` (solo uno lleno) |
| `Venta` (venta) | belongsTo `Cliente` (nulo = consumidor final) · belongsTo `Vehiculo` · belongsTo `Cotizacion` · belongsTo `Usuario` como cajero · belongsTo `Usuario` como técnico · hasMany `DetalleVenta` · hasMany `Pago` · hasOne `ComprobanteEcf` · hasOne `CuentaPorCobrar` · hasMany `MovimientoInventario` |
| `DetalleVenta` (detalle_venta) | belongsTo `Venta` · belongsTo `Producto` / `GomaUsada` / `Servicio` (solo uno lleno) |
| `Pago` (pago) | belongsTo `Venta` |
| `ComprobanteEcf` (comprobante_ecf) | belongsTo `Venta` (1:1) |
| `CuentaPorCobrar` (cuenta_por_cobrar) | belongsTo `Venta` (1:1) · belongsTo `Cliente` |
| `MovimientoInventario` (movimiento_inventario) | belongsTo `Producto` o `GomaUsada` (uno de los dos) · belongsTo `Usuario` · belongsTo `Venta` (opcional) |

Métodos útiles para definir desde el inicio: `Venta::total()` (lee `v_venta_total` o suma las líneas), `Venta::pagado()` (suma de pagos), `Cliente::saldoPendiente()` (suma de `cuenta_por_cobrar` PENDIENTE), `Producto::bajoMinimo()` como scope, `Medida::etiqueta()` que arma «205/55R16».

---

## 7. Migraciones en orden

Una migración por tabla, en el orden que piden las llaves foráneas del script. Detalles para traducir el SQL:

- `INT UNSIGNED AUTO_INCREMENT` → `$table->increments('id')`; en `tipo_vehiculo`, `TINYINT UNSIGNED` → `$table->tinyIncrements('id')`.
- Las llaves foráneas son `unsignedInteger` (o `unsignedTinyInteger` hacia `tipo_vehiculo`) con `->constrained('tabla')`, respetando el nombre del `CONSTRAINT` del script.
- Las restricciones `CHECK` no tienen método en el Schema Builder: se agregan con `DB::statement('ALTER TABLE ... ADD CONSTRAINT ... CHECK (...)')` dentro de la misma migración. MySQL 8 sí las hace cumplir.
- `ENUM` → `$table->enum('rol', [...])` con los mismos valores en mayúsculas.

| # | Migración | Depende de |
|---|---|---|
| 0 | Migraciones propias de Laravel: `sessions`, `cache`, `jobs`, `failed_jobs`, `personal_access_tokens` (Sanctum) | — |
| 1 | `create_usuario_table` | — |
| 2 | `create_cliente_table` | — |
| 3 | `create_plan_flota_table` | cliente |
| 4 | `create_tipo_vehiculo_table` | — |
| 5 | `create_vehiculo_table` | cliente, tipo_vehiculo |
| 6 | `create_medida_table` (único ancho+perfil+rin) | — |
| 7 | `create_producto_table` (check: repuesto o con medida) | medida |
| 8 | `create_goma_usada_table` | medida |
| 9 | `create_servicio_table` | — |
| 10 | `create_precio_servicio_table` (PK compuesta) | servicio, tipo_vehiculo |
| 11 | `create_cotizacion_table` | cliente, usuario |
| 12 | `create_detalle_cotizacion_table` (cascade, check de una sola línea) | cotizacion, producto, goma_usada, servicio |
| 13 | `create_venta_table` (cotizacion_id único) | cliente, vehiculo, cotizacion, usuario |
| 14 | `create_detalle_venta_table` (goma_usada_id único, cascade) | venta, producto, goma_usada, servicio |
| 15 | `create_pago_table` | venta |
| 16 | `create_comprobante_ecf_table` (venta_id y encf únicos) | venta |
| 17 | `create_cuenta_por_cobrar_table` (venta_id único) | venta, cliente |
| 18 | `create_movimiento_inventario_table` (check: producto o goma usada) | producto, goma_usada, usuario, venta |
| 19 | `create_v_venta_total_view` (`DB::statement`) | venta, detalle_venta |
| 20 | `create_v_disponible_por_medida_view` (`DB::statement`) | producto, goma_usada, medida |

Laravel crea por defecto la tabla `users` y una `sessions` con `foreignId('user_id')`. Al iniciar el proyecto hay que quitar `users` de esa migración y dejar `sessions.user_id` como `unsignedInteger` nulo, porque los usuarios viven en `usuario`. La tabla `usuario` no tiene `remember_token`, así que «Recordarme» en el login no funcionará hasta agregarla.

Seeders: los `INSERT` del final del script ya son los datos de prueba (5 usuarios, uno por rol, con la clave `password`; 3 clientes, 4 tipos de vehículo, 4 medidas, 4 productos, 4 gomas usadas, 4 servicios con 9 precios, 3 cotizaciones, 5 ventas). Se pasan tal cual a `DatosPruebaSeeder`.

---

## 8. Rutas por módulo

`routes/web.php` (todas con `auth`; el rol se controla con el middleware y las policies):

| Módulo | Método y ruta | Componente / acción | Roles |
|---|---|---|---|
| M1 | GET/POST `/login`, POST `/logout` | LoginController (P01) | todos |
| M9 | GET `/` → `/panel` | Panel\PanelDelDia (P02) | todos |
| M2 | GET `/inventario` | Inventario\InventarioPorMedida (P03) | todos |
| M2 | GET `/inventario/productos/nuevo` · `/inventario/productos/{producto}/editar` | Inventario\ProductoForm (P05) | GERENCIA, ALMACEN |
| M2 | GET `/inventario/usadas/nueva` · `/inventario/usadas/{gomaUsada}` | Inventario\GomaUsadaForm (P04) | ver: todos; editar: GERENCIA, ALMACEN |
| M2 | GET `/qr/{codigo}` | QrController → ficha de la goma usada | todos |
| M2 | GET `/inventario/movimientos` | Inventario\HistorialMovimientos | GERENCIA, ALMACEN |
| M3 | GET `/servicios` | Servicios\ServiciosYPrecios (P09) | GERENCIA |
| M4 | GET `/clientes` · `/clientes/{cliente}` | Clientes\ListaClientes, Clientes\FichaCliente (P08) | GERENCIA, CAJERO, VENDEDOR |
| M5 | GET `/cotizaciones` · `/cotizaciones/nueva` · `/cotizaciones/{cotizacion}` | Cotizaciones\ListaCotizaciones, Ventas\Mostrador en modo cotización | GERENCIA, VENDEDOR |
| M6 | GET `/ventas` · `/ventas/nueva` | Ventas\ListaVentas, Ventas\Mostrador (P06) | GERENCIA, CAJERO |
| M6 | GET `/ventas/{venta}/cobro` | Ventas\Cobro (P07) | GERENCIA, CAJERO |
| M6 | POST `/ventas/{venta}/anular` | VentaService::anular | GERENCIA |
| M7 | GET `/ecf` | Ecf\MonitorEcf (pendientes, rechazados, reintentar) | GERENCIA, CAJERO |
| M8 | GET `/cuentas-por-cobrar` | Credito\CuentasPorCobrar | GERENCIA, CAJERO |
| M1 | GET `/usuarios` | Usuarios\GestionUsuarios | GERENCIA |

`routes/api.php` (M10, Sanctum):

| Método y ruta | Qué hace | Protección |
|---|---|---|
| GET `/api/v1/disponibilidad?ancho=&perfil=&rin=` | Devuelve las filas de `v_disponible_por_medida` (medida, condición NUEVA o USADA, marca, precio, cantidad). Nada de clientes ni costos. | Token de Sanctum emitido para el complemento «CSG Conector», solo lectura, con límite de peticiones |

`routes/console.php` (tareas programadas):

- Diario: marcar `VENCIDA` las cotizaciones `ABIERTA` cuya fecha `vence` ya pasó.
- Cada pocos minutos: volver a encolar los e-CF en `PENDIENTE` o con error de envío.

---

## 9. Pantallas

Del mapa de navegación de la Semana 4. Las marcadas con ★ son las principales del prototipo.

| Código | Pantalla | Qué hace | Tablas | Lleva a |
|---|---|---|---|---|
| P01 | Iniciar sesión | Correo y contraseña | usuario | P02 |
| P02 ★ | Panel del día (según el rol) | Total vendido hoy, cotizaciones abiertas, gomas bajo el mínimo, e-CF pendientes, botón Nueva venta | venta, producto, cotizacion, comprobante_ecf | P03, P06, P08, P09 |
| P03 ★ | Inventario por medida | Buscador de ancho, perfil y rin que filtra mientras se escribe; filtros Nueva/Usada; alerta en rojo bajo el mínimo; botones + Nuevo y Escanear QR | medida, producto, goma_usada | P04, P05 |
| P04 ★ | Goma usada (registrar / ficha por QR) | Lector de QR con la cámara; medida, marca, vida restante, precio, ubicación, estado; Guardar y Agregar a la venta | goma_usada, movimiento_inventario | P03, P06 |
| P05 | Goma nueva o repuesto | Formulario del producto y registro de entradas | producto, movimiento_inventario | P03 |
| P06 ★ | Cotización y venta (mostrador) | Buscar cliente por nombre, teléfono o RNC (opcional); vehículo; líneas con cantidad y precio; descuento de flota automático; total; Guardar cotización y Cobrar | cotizacion, detalle_cotizacion, venta, detalle_venta, cliente | P07, P03 |
| P07 | Cobro y e-CF | Pagos por método, contado o crédito, emisión del e-CF y su estado | pago, comprobante_ecf, cuenta_por_cobrar | P02 |
| P08 | Clientes y plan de flota | Lista, ficha con vehículos, plan de flota y saldo | cliente, vehiculo, plan_flota | P06 |
| P09 | Servicios y precios | Matriz servicio × tipo de vehículo | servicio, precio_servicio, tipo_vehiculo | — |

Pantallas que no están en el mapa pero el esquema necesita: historial de movimientos de inventario (ya prevista en la validación cruzada de la Semana 4), cuentas por cobrar, monitor de e-CF y gestión de usuarios.

Del lado del portal (fuera de este proyecto): W1 «Encuentra tu Medida» y W2 «Resultado y solicitud de cotización», que llega al vendedor.

---

## 10. Reglas de negocio clave

Las marcadas «(script)» están en el SQL. Las marcadas «(datos de prueba)» se deducen de los INSERT y conviene confirmarlas.

**Inventario**

1. Una medida es única por ancho + perfil + rin; el perfil va vacío en gomas de moto. Ancho y rin mayores que 0. (script)
2. Gomas nuevas y repuestos se controlan por cantidad en `producto`; una goma nueva siempre tiene medida, un repuesto no. (script)
3. `existencia` nunca es negativa; si queda en `existencia_minima` o menos, sale la alerta en P03 y P02. (script + HU-12)
4. `existencia` se guarda por rapidez, pero **todo** cambio pasa por `InventarioService` y crea su `movimiento_inventario`: cantidad positiva entra, negativa sale, nunca 0, y cada movimiento es de un producto o de una goma usada, no de ambos. (script)
5. Cada goma usada es una fila única con su código QR de 10 caracteres (formato `CSG-000101`), vida restante entre 10 y 100 %, ubicación en el patio y estado `DISPONIBLE`, `RESERVADA`, `VENDIDA` o `DESCARTADA`. (script)
6. Solo se publica en el portal lo que tiene `publicado_portal = 1`, está activo y tiene existencia; de las usadas, solo las `DISPONIBLE`. (script, vista)

**Cotización y venta**

7. Cada línea de cotización o de venta es exactamente un producto, una goma usada o un servicio. (script)
8. Una goma usada no se vende dos veces: `detalle_venta.goma_usada_id` es único y su cantidad es siempre 1. Al venderla pasa a `VENDIDA`. (script + HU-07)
9. Una goma usada incluida en una cotización abierta queda `RESERVADA`. (datos de prueba: CSG-000103 está reservada y aparece en la cotización 3)
10. El precio de un servicio depende del tipo de vehículo (`precio_servicio`). (script + HU-11)
11. Una cotización se convierte en una sola venta (`venta.cotizacion_id` único) y pasa a `CONVERTIDA`; si pasa la fecha `vence`, queda `VENCIDA`. (script)
12. La venta puede ser a consumidor final (`cliente_id` nulo) y el vehículo es opcional. El total no se guarda: se calcula como suma de cantidad × precio − descuento (`v_venta_total`). (script)
13. Crear la venta, sus líneas, la salida de inventario y el cambio de estado de la goma usada va en **una sola transacción** (`DB::transaction`), con bloqueo de la fila de la goma o del producto.
14. Una venta puede pagarse con varios pagos y métodos; cada pago es mayor que 0. Cuando la suma de pagos llega al total, la venta pasa a `PAGADA`. (script + datos de prueba)

**Plan de flota y crédito**

15. Un cliente tiene como máximo un plan de flota, con descuento de 0 a 30 %, límite de crédito y días de crédito. (script)
16. En los datos de prueba el descuento de flota se aplicó a gomas y repuestos y no a servicios (venta 3: 10 % sobre las gomas; venta 4: 8 % sobre los repuestos). Confirmar si es la regla.
17. Una venta `CREDITO` crea su `cuenta_por_cobrar` por lo que falta pagar, con vencimiento = fecha de la venta + `dias_credito` del plan. (datos de prueba: venta 3 del 14 dic, 30 días → 13 ene 2027; saldo 17,220 − 5,000 = 12,220)
18. Solo vende a crédito un cliente con plan de flota activo, y el saldo pendiente más la nueva venta no puede pasar su `limite_credito`. (derivado del plan; confirmar)
19. Los abonos se registran como `pago` de esa venta; cuando la venta queda pagada, la cuenta pasa a `SALDADA`. (datos de prueba: venta 5)

**e-CF**

20. Cada venta tiene un solo e-CF: `E31` (crédito fiscal, exige RNC o cédula del cliente) o `E32` (consumo). El número `encf` tiene 13 caracteres (ej. `E320000000001`) y es único. (script)
21. El e-CF se envía por la cola (`EnviarEcfJob`) para no detener la caja: estados `PENDIENTE` → `ENVIADO` → `ACEPTADO` o `RECHAZADO`; cada intento suma en `intentos` y se guarda el `track_id` del proveedor. Hay modo de contingencia si el proveedor no responde. (script + ficha de stack)

**Seguridad y datos personales (Ley 172-13)**

22. Contraseñas con `Hash::make` (bcrypt). La base `csg_gestion` no se expone a internet y está separada de la de WordPress.
23. El RNC o la cédula solo se pide cuando el cliente necesita crédito fiscal.
24. Gerencia puede corregir o anonimizar datos de un cliente; las ventas y los e-CF se conservan por obligación fiscal.

---

## 11. Orden sugerido de construcción

El cronograma de SP1 tiene seis Sprints de dos semanas. Lo que fija la ficha de stack: inventario en el Sprint 1, conexión del portal a la API en el Sprint 2 y e-CF en el Sprint 4. El resto del reparto es propuesta.

**Sprint 0 · Proyecto base**
1. Crear el proyecto Laravel, instalar Livewire, Tailwind (con los colores de CSG), Sanctum y Pest.
2. Conectar MySQL 8 local a la base `csg_gestion`.
3. Repositorio privado en GitHub, ramas `main` y `develop`, GitHub Actions corriendo Pest.
4. Enums, migraciones 0 a 20 y seeders con los datos de prueba. Verificar con DBeaver que quedan 18 tablas y 2 vistas.
5. Modelo `Usuario` como autenticable, login (P01), middleware de rol y layout con barra superior y menú lateral.

**Sprint 1 · Inventario (también es el CRUD de gomas de la Semana V del Seminario)**
6. P03 Inventario por medida con búsqueda en vivo.
7. P05 Goma nueva o repuesto, con entradas y `InventarioService`.
8. P04 Goma usada con `QrService`, ruta `/qr/{codigo}` y lector de QR en el teléfono.
9. Historial de movimientos.

**Sprint 2 · API del portal**
10. Endpoint `/api/v1/disponibilidad`, token de Sanctum para «CSG Conector» y pruebas del contrato.

**Sprint 3 · Servicios, clientes y venta**
11. P09 Servicios y precios.
12. P08 Clientes y vehículos.
13. P06 Mostrador (cotización y venta) y P07 Cobro, con la transacción completa.
14. Vencimiento automático de cotizaciones.

**Sprint 4 · e-CF**
15. Interfaz `ProveedorEcf`, implementación con el ambiente de pruebas del proveedor, `EnviarEcfJob`, monitor de e-CF y contingencia.

**Sprint 5 · Plan de flota y crédito**
16. Plan de flota en P08, descuento automático en P06, ventas a crédito, cuentas por cobrar y abonos.

**Sprint 6 · Panel, reportes y cierre**
17. P02 Panel del día por rol, gestión de usuarios, anulación de ventas.
18. Pruebas de los flujos completos y despliegue en el VPS.

Pruebas mínimas desde el inicio (Pest): no se puede vender dos veces la misma goma usada; la venta descuenta existencia y crea el movimiento; el total coincide con `v_venta_total`; el crédito respeta el límite; un rol sin permiso recibe 403.

---

## 12. Puntos abiertos

Decisiones que el material actual no resuelve. Conviene cerrarlas antes del Sprint en que tocan:

1. **ITBIS:** ningún campo del esquema guarda el impuesto, y el e-CF lo necesita. Decidir antes del Sprint 4 dónde va (por línea o por venta) y crear su migración.
2. **Tipo de vehículo en ventas sin vehículo:** el precio del servicio depende del tipo, pero `venta` no lo guarda cuando no hay vehículo (la venta 2 de prueba cobró el parcho a precio de Carro). Decidir si se agrega a la venta o a la línea.
3. **Anular una venta:** existe el estado `ANULADA`, pero falta definir qué pasa con el inventario y con la goma usada, que no se podría volver a vender mientras su línea siga en `detalle_venta`.
4. **Solicitud de cotización desde el portal (W2):** el mapa dice que llega al vendedor, pero no hay tabla ni endpoint para recibirla.
5. **Proveedor de e-CF:** falta elegirlo; por eso el código usa una interfaz.
6. **Lector e impresión de QR:** falta elegir la librería de JavaScript para leer el QR con la cámara y cómo se imprimen las etiquetas.
7. **Requerimientos RF-01 a RF-18:** el listado no está en los archivos que tengo; hay que mapear cada RF a su historia y módulo en Trello.
8. **Recordarme en el login:** necesita la columna `remember_token` en `usuario`.

---

## 13. Diferencias con la propuesta del 12 de diciembre

La propuesta «DigitalCSG: módulos para gomeras» era para una gomera genérica. Este documento sigue el proyecto real de Chino Super Gomas (ficha de stack y Semana 4), que es más reciente. Cambios principales:

- Cinco roles con correo y contraseña, en lugar de tres roles (dueño, cajero, gomero) con PIN.
- Aplicación web responsive en Laravel, en lugar de app Android que cobra sin internet.
- El e-CF entra en la primera versión (Sprint 4), no en la versión 2.
- El fiado se maneja como crédito de flota (`plan_flota` y `cuenta_por_cobrar`); caja por turno, gastos y abonos como tabla propia quedan para después.
- Se agregan cotizaciones, gomas usadas con QR y la API para el portal.

---

## Instrucción inicial sugerida para el agente de Antigravity

> Lee `docs/ESTRUCTURA_CSG_Gestion.md` y `docs/csg_gestion_mysql8.sql`. Crea un proyecto Laravel con Livewire, Tailwind, Sanctum y Pest. Genera los enums, los modelos y las migraciones exactamente con los nombres de tablas y campos del script, en el orden de la sección 7, y los seeders con sus datos de prueba. No crees tablas que no estén en el script. Después construye el Sprint 0 de la sección 11 y detente para revisión.

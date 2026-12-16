<?php

namespace App\Services;

use App\Enums\CondicionVenta;
use App\Enums\EstadoCotizacion;
use App\Enums\EstadoCuentaPorCobrar;
use App\Enums\EstadoGomaUsada;
use App\Enums\EstadoVenta;
use App\Enums\MetodoPago;
use App\Exceptions\ReglaNegocioException;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CuentaPorCobrar;
use App\Models\DetalleVenta;
use App\Models\GomaUsada;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Models\Vehiculo;
use App\Models\Venta;
use App\Support\Formato;
use Illuminate\Support\Facades\DB;

class VentaService
{
    public function __construct(
        private InventarioService $inventario,
        private PrecioService $precios,
        private CreditoService $credito,
        private CotizacionService $cotizaciones,
    ) {
    }

    /**
     * HU-06 / HU-07: crea la venta, sus líneas, la salida de inventario y el cambio de estado
     * de las gomas usadas en una sola transacción, con bloqueo de filas (regla 13).
     *
     * @param  array{cliente_id?: ?int, vehiculo_id?: ?int, cotizacion_id?: ?int, tecnico_id?: ?int, condicion?: string, lineas: array<int, array{tipo: string, id: int, cantidad: int, precio_unitario: float}>}  $datos
     */
    public function crear(array $datos, Usuario $cajero): Venta
    {
        if (empty($datos['lineas'])) {
            throw new ReglaNegocioException('La venta no tiene líneas.');
        }

        return DB::transaction(function () use ($datos, $cajero) {
            $cliente = ! empty($datos['cliente_id']) ? Cliente::with('planFlota')->findOrFail($datos['cliente_id']) : null;
            $condicion = CondicionVenta::from($datos['condicion'] ?? CondicionVenta::CONTADO->value);
            $porcentaje = $this->precios->porcentajeFlota($cliente);

            // Vehículo: opcional, pero si viene debe ser del cliente.
            $vehiculoId = $datos['vehiculo_id'] ?? null;
            if ($vehiculoId) {
                $vehiculo = Vehiculo::findOrFail($vehiculoId);
                if (! $cliente || $vehiculo->cliente_id !== $cliente->id) {
                    throw new ReglaNegocioException('El vehículo no pertenece al cliente de la venta.');
                }
            }

            // Cotización: se convierte una sola vez (regla 11).
            $cotizacion = null;
            if (! empty($datos['cotizacion_id'])) {
                $cotizacion = Cotizacion::query()->whereKey($datos['cotizacion_id'])->lockForUpdate()->firstOrFail();
                if ($cotizacion->estado !== EstadoCotizacion::ABIERTA) {
                    throw new ReglaNegocioException("La cotización #{$cotizacion->id} está {$cotizacion->estado->etiqueta()}: no se puede convertir.");
                }
            }
            $usadasDeLaCotizacion = $cotizacion
                ? $cotizacion->detalles()->whereNotNull('goma_usada_id')->pluck('goma_usada_id')->all()
                : [];

            // Líneas con su descuento de flota.
            $lineas = [];
            foreach ($datos['lineas'] as $l) {
                $cantidad = $l['tipo'] === 'usada' ? 1 : max(1, (int) $l['cantidad']);
                $precio = round((float) $l['precio_unitario'], 2);
                $lineas[] = [
                    'tipo' => $l['tipo'],
                    'id' => (int) $l['id'],
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'descuento' => $this->precios->descuentoLinea($l['tipo'], $cantidad, $precio, $porcentaje),
                ];
            }
            $total = round(collect($lineas)->sum(fn ($l) => $l['cantidad'] * $l['precio_unitario'] - $l['descuento']), 2);

            if ($condicion === CondicionVenta::CREDITO) {
                if (! $cliente) {
                    throw new ReglaNegocioException('Una venta a crédito necesita un cliente con plan de flota.');
                }
                $this->credito->validar($cliente, $total);
            }

            $venta = Venta::create([
                'cliente_id' => $cliente?->id,
                'vehiculo_id' => $vehiculoId,
                'cotizacion_id' => $cotizacion?->id,
                'cajero_id' => $cajero->id,
                'tecnico_id' => $datos['tecnico_id'] ?? null,
                'fecha' => now(),
                'condicion' => $condicion,
                'estado' => EstadoVenta::ABIERTA,
            ]);

            $usadasVendidas = [];
            foreach ($lineas as $l) {
                $detalle = [
                    'venta_id' => $venta->id,
                    'cantidad' => $l['cantidad'],
                    'precio_unitario' => $l['precio_unitario'],
                    'descuento' => $l['descuento'],
                ];

                switch ($l['tipo']) {
                    case 'producto':
                        $producto = Producto::query()->whereKey($l['id'])->lockForUpdate()->firstOrFail();
                        if (! $producto->activo) {
                            throw new ReglaNegocioException("«{$producto->nombreCompleto()}» está inactivo.");
                        }
                        $this->inventario->salida($producto, $l['cantidad'], $cajero, $venta, "Venta {$venta->id}");
                        $detalle['producto_id'] = $producto->id;
                        break;

                    case 'usada':
                        $goma = GomaUsada::query()->whereKey($l['id'])->lockForUpdate()->firstOrFail();
                        $reservadaParaEsta = $goma->estado === EstadoGomaUsada::RESERVADA && in_array($goma->id, $usadasDeLaCotizacion, true);
                        if ($goma->estado !== EstadoGomaUsada::DISPONIBLE && ! $reservadaParaEsta) {
                            throw new ReglaNegocioException("La goma usada {$goma->codigo_qr} no se puede vender: está {$goma->estado->etiqueta()}.");
                        }
                        $detalle['goma_usada_id'] = $goma->id;
                        $this->inventario->venderGomaUsada($goma, $cajero, $venta);
                        $usadasVendidas[] = $goma->id;
                        break;

                    case 'servicio':
                        $detalle['servicio_id'] = Servicio::where('activo', true)->findOrFail($l['id'])->id;
                        break;

                    default:
                        throw new ReglaNegocioException('Tipo de línea no válido.');
                }

                DetalleVenta::create($detalle);
            }

            if ($cotizacion) {
                $cotizacion->update(['estado' => EstadoCotizacion::CONVERTIDA]);
                $this->cotizaciones->liberarGomas($cotizacion, $usadasVendidas);
            }

            return $venta;
        });
    }

    /**
     * Regla 14 y 19: registra un pago (o abono). Cuando la suma llega al total la venta pasa a
     * PAGADA y, si tenía cuenta por cobrar, esta queda SALDADA.
     */
    public function registrarPago(Venta $venta, MetodoPago|string $metodo, float $monto): Pago
    {
        $metodo = $metodo instanceof MetodoPago ? $metodo : MetodoPago::from($metodo);
        $monto = round($monto, 2);

        return DB::transaction(function () use ($venta, $metodo, $monto) {
            $venta = Venta::query()->whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->estado === EstadoVenta::ANULADA) {
                throw new ReglaNegocioException('La venta está anulada.');
            }
            if ($venta->estado === EstadoVenta::PAGADA) {
                throw new ReglaNegocioException('La venta ya está pagada.');
            }
            if ($monto <= 0) {
                throw new ReglaNegocioException('El pago debe ser mayor que 0.');
            }
            $saldo = $venta->saldo();
            if ($monto > $saldo + 0.005) {
                throw new ReglaNegocioException('El pago ('.Formato::dinero($monto).') pasa el saldo de la venta ('.Formato::dinero($saldo).').');
            }

            $pago = Pago::create([
                'venta_id' => $venta->id,
                'metodo' => $metodo,
                'monto' => $monto,
                'fecha' => now(),
            ]);

            if ($venta->pagado() >= $venta->total() - 0.005) {
                $venta->update(['estado' => EstadoVenta::PAGADA]);
                $venta->cuentaPorCobrar()
                    ->where('estado', EstadoCuentaPorCobrar::PENDIENTE)
                    ->update(['estado' => EstadoCuentaPorCobrar::SALDADA->value]);
            }

            return $pago;
        });
    }

    /**
     * Regla 17: una venta CREDITO crea su cuenta por cobrar por lo que falta pagar,
     * con vencimiento = fecha de la venta + días de crédito del plan.
     */
    public function cerrarACredito(Venta $venta): ?CuentaPorCobrar
    {
        return DB::transaction(function () use ($venta) {
            $venta = Venta::with('cliente.planFlota')->whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->condicion !== CondicionVenta::CREDITO) {
                throw new ReglaNegocioException('La venta no es a crédito.');
            }
            if ($venta->estado !== EstadoVenta::ABIERTA) {
                throw new ReglaNegocioException('La venta ya está cerrada.');
            }
            if ($venta->cuentaPorCobrar()->exists()) {
                return $venta->cuentaPorCobrar;
            }

            $saldo = $venta->saldo();
            if ($saldo <= 0) {
                $venta->update(['estado' => EstadoVenta::PAGADA]);

                return null;
            }

            $this->credito->validar($venta->cliente, $saldo);

            return CuentaPorCobrar::create([
                'venta_id' => $venta->id,
                'cliente_id' => $venta->cliente_id,
                'monto' => $saldo,
                'vence' => $this->credito->fechaVencimiento($venta),
                'estado' => EstadoCuentaPorCobrar::PENDIENTE,
            ]);
        });
    }

    /**
     * Anula la venta (solo gerencia). Decisión tomada para el punto abierto 3:
     * - los productos vuelven al inventario con un movimiento AJUSTE;
     * - las gomas usadas siguen VENDIDAS: su línea sigue en detalle_venta (goma_usada_id único)
     *   y no podrían venderse otra vez;
     * - la cuenta por cobrar, si existía, queda SALDADA;
     * - el e-CF se conserva (la nota de crédito electrónica queda fuera de esta versión).
     */
    public function anular(Venta $venta, Usuario $usuario): void
    {
        DB::transaction(function () use ($venta, $usuario) {
            $venta = Venta::with('detalles.producto')->whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->estado === EstadoVenta::ANULADA) {
                throw new ReglaNegocioException('La venta ya estaba anulada.');
            }

            foreach ($venta->detalles as $detalle) {
                if ($detalle->producto) {
                    $this->inventario->ajuste($detalle->producto, $detalle->cantidad, $usuario, $venta, "Anulación de la venta {$venta->id}");
                }
            }

            $venta->cuentaPorCobrar()
                ->where('estado', EstadoCuentaPorCobrar::PENDIENTE)
                ->update(['estado' => EstadoCuentaPorCobrar::SALDADA->value]);

            $venta->update(['estado' => EstadoVenta::ANULADA]);
        });
    }
}

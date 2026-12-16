<?php

namespace App\Services;

use App\Enums\EstadoGomaUsada;
use App\Enums\TipoMovimiento;
use App\Exceptions\ReglaNegocioException;
use App\Models\GomaUsada;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/**
 * Único punto por donde cambia el inventario: cada cambio crea su movimiento_inventario
 * (cantidad positiva entra, negativa sale, nunca 0; producto o goma usada, no ambos).
 */
class InventarioService
{
    public function __construct(private QrService $qr)
    {
    }

    // ---------------------------------------------------------------- Productos

    public function entrada(Producto $producto, int $cantidad, Usuario $usuario, ?string $nota = null): MovimientoInventario
    {
        if ($cantidad <= 0) {
            throw new ReglaNegocioException('La cantidad de la entrada debe ser mayor que 0.');
        }

        return $this->moverProducto($producto, $cantidad, TipoMovimiento::ENTRADA, $usuario, null, $nota);
    }

    public function salida(Producto $producto, int $cantidad, Usuario $usuario, ?Venta $venta = null, ?string $nota = null): MovimientoInventario
    {
        if ($cantidad <= 0) {
            throw new ReglaNegocioException('La cantidad de la salida debe ser mayor que 0.');
        }

        return $this->moverProducto($producto, -$cantidad, TipoMovimiento::SALIDA, $usuario, $venta, $nota);
    }

    /** Ajuste a una existencia contada físicamente. */
    public function ajustarA(Producto $producto, int $nuevaExistencia, Usuario $usuario, string $nota): MovimientoInventario
    {
        $delta = $nuevaExistencia - $producto->fresh()->existencia;
        if ($delta === 0) {
            throw new ReglaNegocioException('La existencia indicada es igual a la actual: no hay nada que ajustar.');
        }

        return $this->moverProducto($producto, $delta, TipoMovimiento::AJUSTE, $usuario, null, $nota);
    }

    /** Ajuste por diferencia (por ejemplo, devolver al inventario lo de una venta anulada). */
    public function ajuste(Producto $producto, int $delta, Usuario $usuario, ?Venta $venta, string $nota): MovimientoInventario
    {
        return $this->moverProducto($producto, $delta, TipoMovimiento::AJUSTE, $usuario, $venta, $nota);
    }

    private function moverProducto(Producto $producto, int $delta, TipoMovimiento $tipo, Usuario $usuario, ?Venta $venta, ?string $nota): MovimientoInventario
    {
        if ($delta === 0) {
            throw new ReglaNegocioException('Un movimiento de inventario no puede ser de 0 unidades.');
        }

        return DB::transaction(function () use ($producto, $delta, $tipo, $usuario, $venta, $nota) {
            $fila = Producto::query()->whereKey($producto->id)->lockForUpdate()->firstOrFail();

            if ($fila->existencia + $delta < 0) {
                throw new ReglaNegocioException("No hay existencia suficiente de «{$fila->nombreCompleto()}»: quedan {$fila->existencia}.");
            }

            $fila->existencia += $delta;
            $fila->save();
            $producto->existencia = $fila->existencia;

            return MovimientoInventario::create([
                'producto_id' => $fila->id,
                'usuario_id' => $usuario->id,
                'venta_id' => $venta?->id,
                'tipo' => $tipo,
                'cantidad' => $delta,
                'fecha' => now(),
                'nota' => $nota ? mb_substr($nota, 0, 150) : null,
            ]);
        });
    }

    // ---------------------------------------------------------------- Gomas usadas

    /** HU-02: registra una goma usada con su QR (si no trae código, se genera el siguiente). */
    public function registrarGomaUsada(array $datos, Usuario $usuario): GomaUsada
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $codigo = strtoupper(trim($datos['codigo_qr'] ?? '')) ?: $this->qr->siguienteCodigo();

            $goma = GomaUsada::create([
                'codigo_qr' => $codigo,
                'medida_id' => $datos['medida_id'],
                'marca' => $datos['marca'] ?? null,
                'vida_restante_pct' => $datos['vida_restante_pct'],
                'precio' => $datos['precio'],
                'ubicacion' => $datos['ubicacion'] ?? null,
                'estado' => EstadoGomaUsada::DISPONIBLE,
                'fecha_ingreso' => $datos['fecha_ingreso'] ?? today(),
            ]);

            $this->movimientoUsada($goma, 1, TipoMovimiento::ENTRADA, $usuario, null, "Ingreso goma usada {$goma->codigo_qr}");

            return $goma;
        });
    }

    /** HU-07: la goma pasa a VENDIDA y sale del inventario. */
    public function venderGomaUsada(GomaUsada $goma, Usuario $usuario, Venta $venta): void
    {
        $goma->update(['estado' => EstadoGomaUsada::VENDIDA]);
        $this->movimientoUsada($goma, -1, TipoMovimiento::SALIDA, $usuario, $venta, "Goma usada {$goma->codigo_qr} vendida");
    }

    /** DISPONIBLE ↔ DESCARTADA, con su ajuste de inventario. */
    public function cambiarEstadoUsada(GomaUsada $goma, EstadoGomaUsada $nuevo, Usuario $usuario, ?string $nota = null): void
    {
        DB::transaction(function () use ($goma, $nuevo, $usuario, $nota) {
            $goma = GomaUsada::query()->whereKey($goma->id)->lockForUpdate()->firstOrFail();
            $actual = $goma->estado;

            if ($actual === $nuevo) {
                return;
            }
            if ($actual === EstadoGomaUsada::VENDIDA) {
                throw new ReglaNegocioException('Una goma usada vendida no cambia de estado.');
            }
            if ($nuevo === EstadoGomaUsada::VENDIDA) {
                throw new ReglaNegocioException('Una goma se marca como vendida solo al cobrar una venta.');
            }
            if ($nuevo === EstadoGomaUsada::RESERVADA) {
                throw new ReglaNegocioException('Una goma se reserva solo al incluirla en una cotización.');
            }

            $goma->update(['estado' => $nuevo]);

            if ($nuevo === EstadoGomaUsada::DESCARTADA) {
                $this->movimientoUsada($goma, -1, TipoMovimiento::AJUSTE, $usuario, null, $nota ?: "Goma usada {$goma->codigo_qr} descartada");
            } elseif ($actual === EstadoGomaUsada::DESCARTADA) {
                $this->movimientoUsada($goma, 1, TipoMovimiento::AJUSTE, $usuario, null, $nota ?: "Goma usada {$goma->codigo_qr} reintegrada");
            }
        });
    }

    private function movimientoUsada(GomaUsada $goma, int $cantidad, TipoMovimiento $tipo, Usuario $usuario, ?Venta $venta, string $nota): MovimientoInventario
    {
        return MovimientoInventario::create([
            'goma_usada_id' => $goma->id,
            'usuario_id' => $usuario->id,
            'venta_id' => $venta?->id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'fecha' => now(),
            'nota' => mb_substr($nota, 0, 150),
        ]);
    }
}

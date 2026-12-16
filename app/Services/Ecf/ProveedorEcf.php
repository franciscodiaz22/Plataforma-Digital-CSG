<?php

namespace App\Services\Ecf;

use App\Enums\EstadoEcf;
use App\Models\ComprobanteEcf;

/**
 * Proveedor de facturación electrónica (punto abierto 5: falta elegirlo).
 * Cada proveedor real implementa esta interfaz; se elige en config/csg.php (ecf.proveedor).
 */
interface ProveedorEcf
{
    /**
     * Envía el comprobante y devuelve el track_id del proveedor.
     *
     * @throws \RuntimeException si el proveedor no responde (el job lo reintenta: contingencia).
     */
    public function enviar(ComprobanteEcf $comprobante): string;

    /** Consulta el estado de un comprobante ya enviado. */
    public function consultarEstado(ComprobanteEcf $comprobante): EstadoEcf;
}

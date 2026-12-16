<?php

namespace App\Services\Ecf;

use App\Enums\EstadoEcf;
use App\Enums\TipoEcf;
use App\Models\ComprobanteEcf;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Implementación para el ambiente de pruebas: no se conecta a nadie.
 * - Acepta los E32 y los E31 cuyo cliente tiene RNC o cédula; rechaza los demás.
 * - Con ECF_SIMULAR_FALLO=true no responde, para probar los reintentos y la contingencia.
 */
class ProveedorEcfPruebas implements ProveedorEcf
{
    public function enviar(ComprobanteEcf $comprobante): string
    {
        if (config('csg.ecf.simular_fallo')) {
            throw new RuntimeException('El proveedor de e-CF no responde (fallo simulado).');
        }

        return 'TRK-'.str_pad((string) $comprobante->id, 4, '0', STR_PAD_LEFT).'-'.Str::upper(Str::random(6));
    }

    public function consultarEstado(ComprobanteEcf $comprobante): EstadoEcf
    {
        if ($comprobante->tipo_ecf === TipoEcf::E31 && blank($comprobante->venta?->cliente?->rnc_cedula)) {
            return EstadoEcf::RECHAZADO;
        }

        return EstadoEcf::ACEPTADO;
    }
}

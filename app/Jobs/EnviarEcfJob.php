<?php

namespace App\Jobs;

use App\Enums\EstadoEcf;
use App\Models\ComprobanteEcf;
use App\Services\Ecf\ProveedorEcf;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía un e-CF al proveedor. Estados: PENDIENTE → ENVIADO → ACEPTADO | RECHAZADO.
 * Cada intento de envío suma en `intentos`. Si el proveedor no responde, el job se reintenta
 * con espera creciente; si agota los intentos, el comprobante queda PENDIENTE (contingencia)
 * y la tarea programada lo vuelve a encolar.
 */
class EnviarEcfJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> segundos entre intentos */
    public array $backoff = [30, 120, 300, 900];

    public int $uniqueFor = 600;

    public function __construct(public int $comprobanteId)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->comprobanteId;
    }

    public function handle(ProveedorEcf $proveedor): void
    {
        $comprobante = ComprobanteEcf::with('venta.cliente')->find($this->comprobanteId);

        if (! $comprobante || in_array($comprobante->estado, [EstadoEcf::ACEPTADO, EstadoEcf::RECHAZADO], true)) {
            return;
        }

        if ($comprobante->estado === EstadoEcf::PENDIENTE) {
            $comprobante->increment('intentos');
            $trackId = $proveedor->enviar($comprobante); // si falla, lanza y la cola reintenta
            $comprobante->update([
                'estado' => EstadoEcf::ENVIADO,
                'track_id' => $trackId,
                'fecha_envio' => now(),
            ]);
        }

        $estado = $proveedor->consultarEstado($comprobante);
        if ($estado !== $comprobante->estado) {
            $comprobante->update(['estado' => $estado]);
        }
    }

    public function failed(?Throwable $e): void
    {
        Log::warning("e-CF {$this->comprobanteId} en contingencia: ".$e?->getMessage());
    }
}

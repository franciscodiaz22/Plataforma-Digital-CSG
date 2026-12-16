<?php

namespace App\Services\Ecf;

use App\Enums\EstadoEcf;
use App\Enums\EstadoVenta;
use App\Enums\TipoEcf;
use App\Exceptions\ReglaNegocioException;
use App\Jobs\EnviarEcfJob;
use App\Models\ComprobanteEcf;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/** HU-08: emisión del e-CF de cada venta, enviado por la cola para no detener la caja. */
class EcfService
{
    public function emitir(Venta $venta, TipoEcf|string $tipo): ComprobanteEcf
    {
        $tipo = $tipo instanceof TipoEcf ? $tipo : TipoEcf::from($tipo);

        $comprobante = DB::transaction(function () use ($venta, $tipo) {
            $venta = Venta::with('cliente', 'comprobanteEcf')->whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->comprobanteEcf) {
                return $venta->comprobanteEcf; // un solo e-CF por venta
            }
            if ($venta->estado === EstadoVenta::ANULADA) {
                throw new ReglaNegocioException('No se emite e-CF de una venta anulada.');
            }
            if ($tipo === TipoEcf::E31 && blank($venta->cliente?->rnc_cedula)) {
                throw new ReglaNegocioException('El e-CF de crédito fiscal (E31) exige el RNC o la cédula del cliente.');
            }

            return ComprobanteEcf::create([
                'venta_id' => $venta->id,
                'tipo_ecf' => $tipo,
                'encf' => $this->siguienteEncf($tipo),
                'estado' => EstadoEcf::PENDIENTE,
                'intentos' => 0,
            ]);
        });

        if ($comprobante->wasRecentlyCreated) {
            EnviarEcfJob::dispatch($comprobante->id)->afterCommit();
        }

        return $comprobante;
    }

    /** Número e-NCF: tipo + 10 dígitos (E320000000001), único y consecutivo por tipo. */
    public function siguienteEncf(TipoEcf $tipo): string
    {
        $ultimo = ComprobanteEcf::query()
            ->where('tipo_ecf', $tipo)
            ->whereNotNull('encf')
            ->lockForUpdate()
            ->orderByDesc('encf')
            ->value('encf');

        $numero = $ultimo ? (int) substr($ultimo, 3) + 1 : 1;

        return $tipo->value.str_pad((string) $numero, 10, '0', STR_PAD_LEFT);
    }

    /** Reintento manual desde el monitor: un rechazado vuelve a PENDIENTE. */
    public function reintentar(ComprobanteEcf $comprobante): void
    {
        if ($comprobante->estado === EstadoEcf::ACEPTADO) {
            throw new ReglaNegocioException('El e-CF ya fue aceptado.');
        }
        if ($comprobante->estado === EstadoEcf::RECHAZADO) {
            $comprobante->update(['estado' => EstadoEcf::PENDIENTE]);
        }

        EnviarEcfJob::dispatch($comprobante->id);
    }

    /** Tarea programada: vuelve a encolar los PENDIENTES y consulta los ENVIADOS. */
    public function reencolarPendientes(): int
    {
        $ids = ComprobanteEcf::query()
            ->whereIn('estado', [EstadoEcf::PENDIENTE->value, EstadoEcf::ENVIADO->value])
            ->pluck('id');

        $ids->each(fn ($id) => EnviarEcfJob::dispatch($id));

        return $ids->count();
    }
}

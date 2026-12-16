<?php

namespace App\Services;

use App\Enums\EstadoCotizacion;
use App\Enums\EstadoGomaUsada;
use App\Exceptions\ReglaNegocioException;
use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\GomaUsada;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class CotizacionService
{
    /**
     * HU-05: crea la cotización. Las gomas usadas incluidas quedan RESERVADAS (regla 9).
     *
     * @param  array{cliente_id?: ?int, vence?: ?string, lineas: array<int, array{tipo: string, id: int, cantidad: int, precio_unitario: float}>}  $datos
     */
    public function crear(array $datos, Usuario $vendedor): Cotizacion
    {
        if (empty($datos['lineas'])) {
            throw new ReglaNegocioException('La cotización no tiene líneas.');
        }

        return DB::transaction(function () use ($datos, $vendedor) {
            $cotizacion = Cotizacion::create([
                'cliente_id' => $datos['cliente_id'] ?? null,
                'vendedor_id' => $vendedor->id,
                'fecha' => now(),
                'vence' => $datos['vence'] ?? today()->addDays((int) config('csg.cotizacion.dias_vigencia', 7)),
                'estado' => EstadoCotizacion::ABIERTA,
            ]);

            foreach ($datos['lineas'] as $linea) {
                $detalle = [
                    'cotizacion_id' => $cotizacion->id,
                    'cantidad' => max(1, (int) $linea['cantidad']),
                    'precio_unitario' => (float) $linea['precio_unitario'],
                ];

                switch ($linea['tipo']) {
                    case 'producto':
                        $producto = Producto::where('activo', true)->findOrFail($linea['id']);
                        $detalle['producto_id'] = $producto->id;
                        break;

                    case 'usada':
                        $goma = GomaUsada::query()->whereKey($linea['id'])->lockForUpdate()->firstOrFail();
                        if ($goma->estado !== EstadoGomaUsada::DISPONIBLE) {
                            throw new ReglaNegocioException("La goma usada {$goma->codigo_qr} no está disponible ({$goma->estado->etiqueta()}).");
                        }
                        $goma->update(['estado' => EstadoGomaUsada::RESERVADA]);
                        $detalle['goma_usada_id'] = $goma->id;
                        $detalle['cantidad'] = 1;
                        break;

                    case 'servicio':
                        $detalle['servicio_id'] = Servicio::where('activo', true)->findOrFail($linea['id'])->id;
                        break;

                    default:
                        throw new ReglaNegocioException('Tipo de línea no válido.');
                }

                DetalleCotizacion::create($detalle);
            }

            return $cotizacion;
        });
    }

    /** Devuelve a DISPONIBLE las gomas reservadas por la cotización (salvo las indicadas). */
    public function liberarGomas(Cotizacion $cotizacion, array $exceptoIds = []): void
    {
        $ids = $cotizacion->detalles()->whereNotNull('goma_usada_id')->pluck('goma_usada_id')->diff($exceptoIds);

        GomaUsada::query()
            ->whereIn('id', $ids)
            ->where('estado', EstadoGomaUsada::RESERVADA)
            ->update(['estado' => EstadoGomaUsada::DISPONIBLE->value]);
    }

    /** Tarea diaria: las cotizaciones ABIERTAS cuya fecha vence ya pasó quedan VENCIDAS. */
    public function vencerCotizaciones(): int
    {
        $vencidas = Cotizacion::query()
            ->where('estado', EstadoCotizacion::ABIERTA)
            ->whereDate('vence', '<', today())
            ->get();

        foreach ($vencidas as $cotizacion) {
            DB::transaction(function () use ($cotizacion) {
                $cotizacion->update(['estado' => EstadoCotizacion::VENCIDA]);
                $this->liberarGomas($cotizacion);
            });
        }

        return $vencidas->count();
    }
}

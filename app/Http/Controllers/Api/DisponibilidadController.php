<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * HU-01 · API del buscador «Encuentra tu Medida» del portal.
 * Devuelve filas de v_disponible_por_medida: medida, condición, marca, precio y cantidad.
 * Nada de clientes ni costos.
 */
class DisponibilidadController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'ancho' => ['nullable', 'integer', 'min:1', 'max:999'],
            'perfil' => ['nullable', 'integer', 'min:1', 'max:255'],
            'rin' => ['nullable', 'integer', 'min:1', 'max:255'],
        ]);

        $filas = DB::table('v_disponible_por_medida')
            ->when($filtros['ancho'] ?? null, fn ($q, $v) => $q->where('ancho', $v))
            ->when($filtros['perfil'] ?? null, fn ($q, $v) => $q->where('perfil', $v))
            ->when($filtros['rin'] ?? null, fn ($q, $v) => $q->where('rin', $v))
            ->orderBy('ancho')->orderBy('perfil')->orderBy('rin')->orderBy('condicion')->orderBy('precio')
            ->get()
            ->map(fn ($f) => [
                'medida' => $f->perfil ? "{$f->ancho}/{$f->perfil}R{$f->rin}" : "{$f->ancho}R{$f->rin}",
                'ancho' => (int) $f->ancho,
                'perfil' => $f->perfil === null ? null : (int) $f->perfil,
                'rin' => (int) $f->rin,
                'condicion' => $f->condicion,
                'marca' => $f->marca,
                'precio' => (float) $f->precio,
                'cantidad' => (int) $f->cantidad,
            ]);

        return response()->json([
            'data' => $filas,
            'moneda' => 'DOP',
            'consultado_en' => now()->toIso8601String(),
        ]);
    }
}

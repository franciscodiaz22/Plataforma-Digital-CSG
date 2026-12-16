<?php

namespace App\Services;

use App\Models\GomaUsada;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;

class QrService
{
    /** Siguiente código libre con el formato CSG-000000. */
    public function siguienteCodigo(): string
    {
        $prefijo = config('csg.qr.prefijo', 'CSG-');
        $digitos = (int) config('csg.qr.digitos', 6);
        $inicio = strlen($prefijo) + 1;

        $max = (int) GomaUsada::query()
            ->where('codigo_qr', 'like', $prefijo.'%')
            ->max(DB::raw("CAST(SUBSTRING(codigo_qr, {$inicio}) AS UNSIGNED)"));

        return $prefijo.str_pad((string) ($max + 1), $digitos, '0', STR_PAD_LEFT);
    }

    /** Normaliza lo que lee la cámara: un código suelto o la URL /qr/{codigo}. */
    public function extraerCodigo(string $leido): ?string
    {
        $leido = trim($leido);
        if (preg_match('~(CSG-\d{6})~i', $leido, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('~^\d{1,6}$~', $leido)) { // escrito a mano: «101» → CSG-000101
            return config('csg.qr.prefijo', 'CSG-').str_pad($leido, (int) config('csg.qr.digitos', 6), '0', STR_PAD_LEFT);
        }

        return null;
    }

    /** URL que va dentro de la etiqueta: abre la ficha de la goma al escanearla. */
    public function url(string $codigo): string
    {
        return route('qr.ver', $codigo);
    }

    /** SVG del QR (sin cabecera XML) para mostrarlo o imprimir la etiqueta. */
    public function svg(string $codigo): string
    {
        $opciones = new QROptions([
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
        ]);

        return (new QRCode($opciones))->render($this->url($codigo));
    }
}

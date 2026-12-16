<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Etiqueta {{ $goma->codigo_qr }}</title>
    <style>
        @page { size: 62mm 40mm; margin: 2mm; }
        body { font-family: Archivo, Arial, sans-serif; margin: 0; }
        .etiqueta { display: flex; align-items: center; gap: 3mm; width: 58mm; height: 36mm; border: 1px dashed #999; padding: 1mm; box-sizing: border-box; }
        .qr svg { width: 30mm; height: 30mm; }
        .codigo { font-family: monospace; font-size: 12pt; font-weight: bold; }
        .medida { font-size: 14pt; font-weight: 800; color: #0A0A82; }
        .marca { font-size: 9pt; }
        .csg { background: #FFD400; color: #0A0A82; font-weight: 800; font-size: 8pt; padding: 0 2px; display: inline-block; }
        @media print { .acciones { display: none; } .etiqueta { border: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="etiqueta">
        <div class="qr">{!! $svg !!}</div>
        <div>
            <span class="csg">CSG</span>
            <div class="medida">{{ $goma->medida->etiqueta() }}</div>
            <div class="marca">{{ $goma->marca }} · {{ $goma->vida_restante_pct }} %</div>
            <div class="codigo">{{ $goma->codigo_qr }}</div>
        </div>
    </div>
    <p class="acciones"><button onclick="window.print()">Imprimir</button></p>
</body>
</html>

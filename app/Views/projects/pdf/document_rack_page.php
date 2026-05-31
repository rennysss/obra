<?php
/**
 * HTML para Dompdf: última hoja — rack (A4 horizontal, mismo formato que el resto del PDF).
 * Encabezado tipo lámina: título RACK, regla, logo; línea vertical y número de hoja; diagrama centrado.
 *
 * Variables: logoCoverDataUri, rackSvgPdf, rackPngPdf, rackPdfPageNumber (int).
 */
/** @var string $logoCoverDataUri */
/** @var ?string $rackSvgPdf */
/** @var ?string $rackPngPdf */
/** @var int $rackPdfPageNumber */
$nPagina = max(1, (int) ($rackPdfPageNumber ?? 5));
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #111;
            margin: 0;
        }
        .rack-pdf-page {
            position: relative;
            width: 100%;
            min-height: 178mm;
            background: #ffffff;
        }
        /* Encabezado: título a la izquierda, logo a la derecha (misma idea que portada). */
        .rack-pdf-head {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0 0 0 0;
        }
        .rack-pdf-head td {
            border: none;
            padding: 0 0 2mm 0;
            vertical-align: bottom;
        }
        .rack-pdf-head-title {
            width: 72%;
        }
        .rack-pdf-head-logo {
            width: 28%;
            text-align: right;
            white-space: nowrap;
            padding-left: 4mm;
        }
        .rack-pdf-title {
            margin: 0;
            padding: 0;
            font-size: 22pt;
            font-weight: bold;
            letter-spacing: 0.12em;
            color: #000000;
            line-height: 1;
            font-family: Helvetica, Arial, sans-serif;
        }
        .rack-pdf-logo-img {
            height: 9mm;
            width: auto;
            max-width: 42mm;
            vertical-align: bottom;
            display: inline-block;
        }
        /* Regla horizontal bajo el encabezado. */
        .rack-pdf-rule {
            width: 100%;
            height: 0;
            border: none;
            border-bottom: 1.25pt solid #000000;
            margin: 0 0 5mm 0;
            padding: 0;
        }
        /* Línea vertical gris a la derecha (referencia lámina). */
        .rack-pdf-vline {
            position: absolute;
            top: 0;
            right: 10mm;
            width: 1px;
            height: 100%;
            background: #94a3b8;
            z-index: 1;
        }
        /* Número de hoja en círculo gris, abajo a la derecha. */
        .rack-pdf-page-num {
            position: absolute;
            right: 14mm;
            bottom: 8mm;
            z-index: 2;
            width: 9mm;
            height: 9mm;
            border-radius: 50%;
            background: #e2e8f0;
            border: 1px solid #94a3b8;
            color: #334155;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: center;
            line-height: 9mm;
            font-family: Helvetica, Arial, sans-serif;
        }
        .rack-wrap {
            width: 100%;
            margin: 0 auto;
            padding: 0 16mm 14mm 0;
            text-align: center;
        }
        .rack-wrap img.rack-pdf-img {
            display: block;
            width: auto;
            max-width: 100%;
            height: auto;
            max-height: 148mm;
            margin: 0 auto;
        }
        .rack-wrap svg {
            display: block;
            width: auto;
            max-width: 100%;
            height: auto;
            max-height: 148mm;
            min-height: 50mm;
            margin: 0 auto;
        }
        .rack-pdf-empty {
            margin: 8mm 14mm 0 0;
            font-size: 10pt;
            color: #334155;
        }
    </style>
</head>
<body>

    <div class="rack-pdf-page">
        <div class="rack-pdf-vline" aria-hidden="true"></div>
        <div class="rack-pdf-page-num"><?= (int) $nPagina ?></div>

        <table class="rack-pdf-head" role="presentation">
            <tr>
                <td class="rack-pdf-head-title">
                    <p class="rack-pdf-title">RACK</p>
                </td>
                <td class="rack-pdf-head-logo">
                    <img class="rack-pdf-logo-img" src="<?= esc($logoCoverDataUri, 'attr') ?>" alt="" width="154" height="53"/>
                </td>
            </tr>
        </table>
        <hr class="rack-pdf-rule" />

        <?php if ($rackSvgPdf === null || $rackSvgPdf === '') : ?>
            <p class="rack-pdf-empty">No hay rack configurado (tipo de rack / unidades) o el proyecto no define un modelo de gabinete.</p>
        <?php elseif (! empty($rackPngPdf)) : ?>
            <div class="rack-wrap"><img class="rack-pdf-img" src="<?= esc($rackPngPdf, 'attr') ?>" alt="" /></div>
        <?php else : ?>
            <p class="rack-pdf-empty" style="margin-bottom:2mm;">No se pudo rasterizar el rack (Imagick, librsvg o ImageMagick en CLI ayudan). Se intenta el dibujo vectorial.</p>
            <div class="rack-wrap"><?= $rackSvgPdf ?></div>
        <?php endif; ?>
    </div>

</body>
</html>

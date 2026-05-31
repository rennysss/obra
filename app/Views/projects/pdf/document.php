<?php
/**
 * HTML para Dompdf. Hoja 1 portada: marca del proyecto a 60px (50 % más que 40px), pegada al borde superior de la franja negra;
 * franja negra hasta los bordes izquierdo y derecho de la hoja (bleed que compensa @page); ciudad/estado alineada con la marca; leyenda «Cableado Estructurado» en HTML (48 px, 60 % menos que 120 px; color #c2c2c2); línea vertical y revisión; hojas 2–4 planos por sector (red, Wi-Fi, CCTV).
 *
 * Variables: project, logoCoverDataUri, pdfCoverRevision, generatedAt, hasFloorplan, planFloorDataUri, planFloorW,
 * planFloorH, planMarkersPdfNetwork, planMarkersPdfWifi, planMarkersPdfCctv,
 * planCountRed, planCountWifi, planCountCctv, planMarkerRed, planMarkerWifi, planMarkerCctv.
 */
/** @var string $logoCoverDataUri */
/** @var string $pdfCoverRevision */
$cPdf   = trim((string) ($project['city'] ?? ''));
$sPdf   = trim((string) ($project['state'] ?? ''));
$coverCityLine = ($cPdf !== '' || $sPdf !== '')
    ? trim($cPdf . ($cPdf !== '' && $sPdf !== '' ? ', ' : '') . $sPdf)
    : '—';
// Eje izquierdo de la marca y leyenda respecto al área útil (coincide con el borde izquierdo del contenido tras @page).
$coverTextInset = '0';
// Bleed izquierdo de la franja negra: debe coincidir con el margin izquierdo de @page para que la barra llegue al borde de la hoja.
$coverBandBleedLeft = '12mm';
// Bleed derecho: igual al margin derecho de @page para que la barra llegue al borde derecho de la hoja.
$coverBandBleedRight = '12mm';
// Ciudad/estado: mismo offset que el área útil para alinear el texto con la marca (p. ej. «G» bajo «C»).
$coverCityPadLeft = $coverBandBleedLeft;
// Mayor = borde inferior de la marca más arriba (más separado de la franja negra, texto legible).
$coverBandHalfMm = '7mm';
// Centro vertical → borde inferior de la franja (leyenda con separación fija debajo).
$coverBandBottomFromCenterMm = '12.5mm';
// Separación entre borde inferior de la franja y la leyenda (referencia ~20pt).
$coverTaglineGapBelowBand = '20pt';
// Línea vertical: insetada desde el borde derecho (~5–10 % en A4).
$coverVlineRight = '10mm';
// “Revisión”: a la izquierda de la línea vertical.
$coverRevisionRight = '14mm';
// Padding derecho de la franja para que el logo no choque con la línea.
$coverBandPadRight = '14mm';
// Leyenda portada: 60 % menos que 120 px → 48 px (120 × 0,4).
$coverTaglineFontPx = (int) round(120 * 0.4);
// Color de la leyenda «Cableado Estructurado» (#hex fijo; no usar esc(..., 'css') en la regla).
$coverTaglineColor = '#c2c2c2';
// Texto de marca (HTML): 40px × 1,5 = 60px; distancia a la franja con $coverBandHalfMm + translateY(20px) en CSS.
$coverTitleRaw = trim((string) ($project['name'] ?? 'Proyecto'));
// Alto máximo (mm) del rectángulo del plano en hojas 2–4; el ancho se deriva del aspecto nativo en plan_floor_stack.
$pdfPlanMaxDisplayH = 176.0;
?>
<!DOCTYPE html>
<html lang="es">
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
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        h1.doc-title {
            font-size: 13pt;
            margin: 0 0 2mm;
            color: #0f172a;
            font-family: Helvetica, Arial, sans-serif;
        }
        /* Hojas 2–4: plano alineado por caja de aspecto; título en franja flotante encima (z-index alto). */
        .pdf-plan-page-wrap {
            position: relative;
            width: 100%;
        }
        .pdf-plan-float-head {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            background: transparent;
            padding: 2mm 3mm 2mm 0;
            border-bottom: 2.5pt solid #000000;
            box-sizing: border-box;
        }
        .pdf-plan-float-head h1.doc-title {
            margin: 0;
            font-size: 11pt;
            line-height: 1.2;
            color: #0f172a;
            font-family: Helvetica, Arial, sans-serif;
            /* Contorno suave para leer el título sobre el plano sin capa blanca encima. */
            text-shadow: 0 0 3px #fff, 0 0 8px #fff, 1px 1px 0 #fff, -1px -1px 0 #fff;
        }
        /* Simbología (hoja equipos de red): esquina inferior derecha, caja compacta. */
        .pdf-plan-legend {
            position: absolute;
            top: auto;
            bottom: 5mm;
            right: 2mm;
            /* 20 px menos que 36 mm de ancho base (caja compacta). */
            width: calc(36mm - 20px);
            z-index: 80;
            font-family: Helvetica, Arial, sans-serif;
            box-sizing: border-box;
            border: 1px solid #000000;
            background: #ffffff;
            line-height: 1;
        }
        .pdf-plan-legend-head {
            background: #000000;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
            font-size: 6.5pt;
            letter-spacing: 0.06em;
            padding: 1mm 1.2mm;
            margin: 0;
        }
        .pdf-plan-legend-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .pdf-plan-legend-table td {
            border: none;
            padding: 0.45mm 1mm;
            vertical-align: middle;
        }
        .pdf-plan-legend-icon {
            width: 9mm;
            text-align: center;
        }
        .pdf-plan-legend-icon img {
            display: block;
            margin: 0 auto;
            max-height: 13px;
            width: auto;
            max-width: 16px;
        }
        .pdf-plan-legend-label {
            font-size: 5.5pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            line-height: 1.05;
        }
        .pdf-plan-legend-dot {
            box-sizing: border-box;
        }
        .pdf-plan-sheet-body {
            width: 100%;
            margin: 0 auto;
            text-align: center;
            overflow: visible;
            position: relative;
            z-index: 1;
        }
        .pdf-plan-page .plan-wrap {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
        }
        .pdf-plan-page .plan-floor-aspect {
            position: relative;
            width: 100%;
        }
        .pdf-plan-page .plan-floor-frame--aspect-fill {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            max-height: none;
            max-width: none;
            margin: 0;
            overflow: visible;
        }
        .pdf-plan-page .plan-floor-aspect .plan-floor-bg {
            max-height: none !important;
            width: 100% !important;
            height: auto !important;
        }
        .pdf-plan-page-wrap--no-floor .pdf-plan-no-floor-msg {
            margin: 0;
            padding: 26mm 0 0 0;
            text-align: left;
        }
        .muted {
            color: #64748b;
            font-size: 8.5pt;
            margin: 0 0 3mm;
            font-family: Helvetica, Arial, sans-serif;
        }
        /* —— Portada: alineación izquierda (marca, ciudad, leyenda), franja negra, logo a la derecha —— */
        .cover-page {
            position: relative;
            height: 178mm;
            min-height: 178mm;
            background: #ffffff;
            text-align: left;
            font-family: Helvetica, Arial, sans-serif;
            /* Permite que la franja negra se dibuje en los márgenes de página (bleed izquierdo y derecho). */
            overflow: visible;
        }
        .cover-vline {
            position: absolute;
            /* De borde a borde de la hoja: compensa el margin de @page (mismo valor que $coverBandBleedLeft). */
            top: -<?= $coverBandBleedLeft ?>;
            bottom: -<?= $coverBandBleedLeft ?>;
            right: <?= $coverVlineRight ?>;
            width: 1px;
            height: auto;
            background: #000000;
            z-index: 6;
        }
        .cover-revision {
            position: absolute;
            right: <?= $coverRevisionRight ?>;
            bottom: 8mm;
            font-size: 9.5pt;
            font-weight: bold;
            color: #000000;
            z-index: 6;
            font-family: Helvetica, Arial, sans-serif;
        }
        /*
         * Portada hoja 1: franja negra a ancho de hoja (bleed izq./der.); línea vertical a todo el alto de la hoja; marca pegada arriba de la franja.
         */
        .cover-body {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 178mm;
            max-height: 178mm;
            padding: 0;
            font-family: Helvetica, Arial, sans-serif;
            box-sizing: border-box;
        }
        .cover-title {
            position: absolute;
            left: <?= $coverTextInset ?>;
            right: <?= $coverRevisionRight ?>;
            bottom: calc(50% + <?= $coverBandHalfMm ?>);
            margin: 0;
            padding: 0;
            line-height: 1;
            text-align: left;
            font-family: Helvetica, Arial, sans-serif;
            z-index: 2;
            display: block;
        }
        /* Marca: 60px; 20 px hacia abajo para acercarla al rectángulo negro (15 + 5 px). */
        .cover-title.cover-marca {
            font-size: 60px;
            font-weight: bold;
            color: #000000;
            letter-spacing: -0.02em;
            line-height: 1;
            transform: translateY(20px);
        }
        .cover-tagline-plain {
            margin: 0;
            padding: 0;
            font-family: Helvetica, Arial, sans-serif;
            font-size: <?= (int) $coverTaglineFontPx ?>px;
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.02em;
            /* Literal hex fijado arriba; no usar esc(...,'css') aquí: altera # y el color falla en Dompdf. */
            color: <?= $coverTaglineColor ?>;
        }
        .cover-band {
            position: absolute;
            /* Extiende la barra hasta los bordes izquierdo y derecho de la hoja (compensa @page). */
            left: -<?= $coverBandBleedLeft ?>;
            right: -<?= $coverBandBleedRight ?>;
            top: 50%;
            transform: translateY(-50%);
            background: #000000;
            color: #ffffff;
            padding: 4.5mm <?= $coverBandPadRight ?> 4.5mm <?= $coverTextInset ?>;
            margin: 0;
            width: auto;
            box-sizing: border-box;
            z-index: 1;
        }
        .cover-band-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .cover-band-table td {
            border: none;
            vertical-align: middle;
        }
        /* Especificidad: debe ganar a .cover-band-table td para que padding-left no se anule. */
        .cover-band-table td.cover-city {
            font-size: 14pt;
            font-weight: bold;
            color: #ffffff;
            letter-spacing: 0.02em;
            font-family: Helvetica, Arial, sans-serif;
            text-align: left;
            vertical-align: middle;
            padding: 0;
            padding-left: <?= $coverCityPadLeft ?>;
        }
        .cover-logo-cell {
            text-align: right;
            width: 28%;
            white-space: nowrap;
            padding: 0;
            padding-left: 5mm;
            vertical-align: middle;
        }
        .cover-logo-img {
            height: 9.9mm;
            width: auto;
            max-width: 46.2mm;
            vertical-align: middle;
            display: inline-block;
        }
        /*
         * Leyenda en HTML: Dompdf suele no respetar fill/font-size en texto SVG de la portada.
         * translateY(-10px) sube la leyenda respecto al cálculo de top.
         */
        .cover-tagline {
            position: absolute;
            left: <?= $coverTextInset ?>;
            right: <?= $coverRevisionRight ?>;
            top: calc(50% + <?= $coverBandBottomFromCenterMm ?> + <?= $coverTaglineGapBelowBand ?>);
            margin: 0;
            padding: 0;
            text-align: left;
            line-height: 1.05;
            z-index: 5;
            transform: translateY(-10px);
        }
        .plan-wrap {
            width: 100%;
            margin: 0;
            padding: 0;
        }
        /*
         * Fondo: imagen del plano + marcadores superpuestos.
         * Importante: no usar font-size:0 en el contenedor — Dompdf puede colapsar la altura
         * de la imagen y dejar la hoja en blanco (solo el título).
         */
        .plan-stack {
            width: 100%;
            margin: 0;
            padding: 0;
            font-size: 1px;
            line-height: 1;
        }
        .plan-floor-frame {
            position: relative;
            display: block;
            width: 100%;
            margin: 0;
            padding: 0;
            max-height: 175mm;
            overflow: visible;
        }
        .plan-stack .plan-floor-bg {
            position: relative;
            display: block;
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: 175mm;
            margin: 0;
            padding: 0;
            vertical-align: top;
            font-size: 10pt;
            line-height: normal;
        }
        .plan-marker-layer {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            font-size: 10pt;
            line-height: normal;
        }
        .plan-marker-pin {
            position: absolute;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Hoja 1: Portada -->
    <div class="page cover-page">
        <div class="cover-vline" aria-hidden="true"></div>
        <div class="cover-revision">Revisión <?= esc((string) ($pdfCoverRevision ?? '1.1')) ?></div>
        <div class="cover-body">
            <h1 class="cover-title cover-marca"><?= esc($coverTitleRaw) ?></h1>
            <div class="cover-band">
                <table class="cover-band-table">
                    <tr>
                        <td class="cover-city"><?= esc($coverCityLine) ?></td>
                        <td class="cover-logo-cell">
                            <img class="cover-logo-img" src="<?= esc($logoCoverDataUri, 'attr') ?>" alt="" width="154" height="53"/>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="cover-tagline">
                <p class="cover-tagline-plain" lang="es" style="color: <?= $coverTaglineColor ?>;">Cableado Estructurado</p>
            </div>
        </div>
    </div>

    <!-- Hoja 2: Sector de equipos de red — plano alineado por aspecto; título flotante -->
    <div class="page pdf-plan-page">
        <?php if (! $hasFloorplan) : ?>
        <div class="pdf-plan-page-wrap pdf-plan-page-wrap--no-floor">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector de Equipos de Red') ?></h1>
            </div>
            <p class="pdf-plan-no-floor-msg">No hay plano cargado para este proyecto.</p>
        </div>
        <?php else : ?>
        <div class="pdf-plan-page-wrap">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector de Equipos de Red') ?></h1>
            </div>
            <?= view('projects/pdf/partials/plan_network_simbologia', ['markers' => $planMarkersPdfNetwork]) ?>
            <div class="pdf-plan-sheet-body">
                <div class="plan-wrap"><?= view('projects/pdf/partials/plan_floor_stack', [
                    'floorUri'             => $planFloorDataUri,
                    'floorW'               => $planFloorW,
                    'floorH'               => $planFloorH,
                    'markers'              => $planMarkersPdfNetwork,
                    'plainMarkers'         => false,
                    'markerShowLabels'     => false,
                    'maxDisplayHeightMm'   => $pdfPlanMaxDisplayH,
                ]) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Hoja 3: Sector Wi-Fi — plano alineado; título flotante -->
    <div class="page pdf-plan-page">
        <?php if (! $hasFloorplan) : ?>
        <div class="pdf-plan-page-wrap pdf-plan-page-wrap--no-floor">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector Wi-Fi') ?></h1>
            </div>
            <p class="pdf-plan-no-floor-msg">No hay plano cargado para este proyecto.</p>
        </div>
        <?php else : ?>
        <div class="pdf-plan-page-wrap">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector Wi-Fi') ?></h1>
            </div>
            <div class="pdf-plan-sheet-body">
                <div class="plan-wrap"><?= view('projects/pdf/partials/plan_floor_stack', [
                    'floorUri'             => $planFloorDataUri,
                    'floorW'               => $planFloorW,
                    'floorH'               => $planFloorH,
                    'markers'              => $planMarkersPdfWifi,
                    'plainMarkers'         => false,
                    'markerShowLabels'     => false,
                    'maxDisplayHeightMm'   => $pdfPlanMaxDisplayH,
                ]) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Hoja 4: Sector CCTV — plano alineado; título flotante -->
    <div class="page pdf-plan-page">
        <?php if (! $hasFloorplan) : ?>
        <div class="pdf-plan-page-wrap pdf-plan-page-wrap--no-floor">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector CCTV') ?></h1>
            </div>
            <p class="pdf-plan-no-floor-msg">No hay plano cargado para este proyecto.</p>
        </div>
        <?php else : ?>
        <div class="pdf-plan-page-wrap">
            <div class="pdf-plan-float-head">
                <h1 class="doc-title"><?= esc('Sector CCTV') ?></h1>
            </div>
            <div class="pdf-plan-sheet-body">
                <div class="plan-wrap"><?= view('projects/pdf/partials/plan_floor_stack', [
                    'floorUri'             => $planFloorDataUri,
                    'floorW'               => $planFloorW,
                    'floorH'               => $planFloorH,
                    'markers'              => $planMarkersPdfCctv,
                    'plainMarkers'         => false,
                    'markerShowLabels'     => false,
                    'maxDisplayHeightMm'   => $pdfPlanMaxDisplayH,
                ]) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>

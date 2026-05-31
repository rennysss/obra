<?php
/**
 * Plano: imagen raster + marcadores (icono PNG/SVG o punto de color; etiquetas opcionales).
 *
 * @var string                $floorUri data:image/...
 * @var int                   $floorW
 * @var int                   $floorH
 * @var list<array<string, mixed>> $markers Celas de floorplan_pdf_markers_dompdf_cells
 * @var bool                  $plainMarkers Si true: solo punto de color (sin icono ni texto). Si false: icono del equipo sobre el plano.
 * @var bool                  $markerShowLabels Si false: no se muestra el nombre bajo el icono (p. ej. PDF con equipos sobre el plano).
 * @var float|null            $maxDisplayHeightMm Tope de alto visible del plano (mm); el ancho se deriva del aspecto nativo para alinear % con la imagen.
 */
$markers       = $markers ?? [];
$plainMarkers  = ! empty($plainMarkers ?? false);
$markerShowLabels = ($markerShowLabels ?? true);
$fw            = max(2, (int) $floorW);
$fh            = max(2, (int) $floorH);
$maxH = isset($maxDisplayHeightMm) && (float) $maxDisplayHeightMm > 0.0
    ? (float) $maxDisplayHeightMm
    : 172.0;
// Ancho máximo (mm) para que el alto del rectángulo de aspecto no supere $maxH.
$maxWmm      = min(292.0, max(40.0, $maxH * ($fw / $fh)));
$aspectStyle = ' style="max-width: min(100%, ' . number_format($maxWmm, 2, '.', '') . 'mm);margin:0 auto;"';
// padding-top % = alto relativo al ancho; misma proporción que la imagen nativa (coords. de marcadores).
$padTopPct = number_format(100.0 * $fh / $fw, 6, '.', '');
?>
<div class="plan-stack">
    <!-- Caja con relación de aspecto explícita: Dompdf alinea la capa % con el mismo rectángulo que la imagen escalada. -->
    <div class="plan-floor-aspect"<?= $aspectStyle ?>>
        <div class="plan-floor-aspect-ratio" style="width:100%;padding-top:<?= $padTopPct ?>%;height:0;overflow:hidden;line-height:0;font-size:0;"></div>
        <div class="plan-floor-frame plan-floor-frame--aspect-fill">
        <img
            class="plan-floor-bg"
            src="<?= esc($floorUri, 'attr') ?>"
            alt=""
            width="<?= $fw ?>"
            height="<?= $fh ?>"
            style="display:block;width:100%;height:auto;max-width:none;"
        />
        <div class="plan-marker-layer">
            <?php foreach ($markers as $pm) : ?>
            <div
                class="plan-marker-pin"
                style="left: <?= esc((string) ($pm['lp'] ?? '0'), 'attr') ?>%;top: <?= esc((string) ($pm['tp'] ?? '0'), 'attr') ?>%;transform: translate(-50%, -50%) rotate(<?= esc((string) ($pm['rot'] ?? '0'), 'attr') ?>deg);"
            >
                <?php
                $dp = (int) ($pm['dot_px'] ?? 18);
                $dp = max(8, min(48, $dp));
                if ($plainMarkers) {
                    $dp = max(14, min(56, (int) round($dp * 1.35)));
                }
                ?>
                <?php if (! $plainMarkers && trim((string) ($pm['icon'] ?? '')) !== '') : ?>
                    <img
                        src="<?= esc((string) $pm['icon'], 'attr') ?>"
                        alt=""
                        style="display:block;margin:0 auto;width:<?= (int) ($pm['icon_px'] ?? 32) ?>px;height:auto;"
                    />
                <?php else : ?>
                    <span
                        style="display:block;margin:0 auto;width:<?= $dp ?>px;height:<?= $dp ?>px;border-radius:999px;background:<?= esc((string) ($pm['fil'] ?? 'rgba(37,99,235,0.35)'), 'css') ?>;border:2px solid <?= esc((string) ($pm['stk'] ?? '#2563eb'), 'css') ?>;"
                    ></span>
                <?php endif; ?>
                <?php if ($markerShowLabels && ! $plainMarkers && trim((string) ($pm['lab'] ?? '')) !== '') : ?>
                <div style="margin-top:2px;font-family:Helvetica,Arial,sans-serif;font-size:7.5pt;color:#0f172a;font-weight:bold;white-space:nowrap;">
                    <?= esc((string) ($pm['lab'] ?? '')) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach ?>
        </div>
        </div>
    </div>
</div>

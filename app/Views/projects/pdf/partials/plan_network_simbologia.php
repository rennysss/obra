<?php
/**
 * Simbología para PDF (hoja equipos de red): filas por icono distinto en los marcadores.
 *
 * @var list<array<string, mixed>> $markers Celdas de floorplan_pdf_markers_dompdf_cells
 */
$markers = $markers ?? [];
$seen      = [];
$legendRows = [];
foreach ($markers as $pm) {
    if (! is_array($pm)) {
        continue;
    }
    $icon = trim((string) ($pm['icon'] ?? ''));
    $key  = $icon !== '' ? 'i:' . md5($icon) : 'd:' . md5((string) ($pm['stk'] ?? '') . '|' . (string) ($pm['fil'] ?? ''));
    if (isset($seen[$key])) {
        continue;
    }
    $seen[$key] = true;
    $lab = trim((string) ($pm['lab'] ?? ''));
    if ($lab === '' || $lab === '·') {
        $lab = 'Equipo';
    }
    if (mb_strlen($lab) > 20) {
        $lab = mb_substr($lab, 0, 17) . '…';
    }
    $legendRows[] = [
        'icon'    => $icon,
        'lab'     => $lab,
        'stk'     => (string) ($pm['stk'] ?? '#1d4ed8'),
        'fil'     => (string) ($pm['fil'] ?? 'rgba(29,78,216,0.28)'),
        'dot_px'  => max(10, min(36, (int) ($pm['dot_px'] ?? 18))),
        'icon_px' => max(14, min(40, (int) ($pm['icon_px'] ?? 28))),
    ];
}
// Máximo de filas (caja compacta en esquina inferior derecha).
$legendRows = array_slice($legendRows, 0, 10);
if ($legendRows === []) {
    $legendRows[] = [
        'icon'    => '',
        'lab'     => 'Equipo de red',
        'stk'     => '#1d4ed8',
        'fil'     => 'rgba(29,78,216,0.28)',
        'dot_px'  => 18,
        'icon_px' => 28,
    ];
}
?>
<div class="pdf-plan-legend" role="region" aria-label="Simbología de iconos">
    <div class="pdf-plan-legend-head">SIMBOLOGÍA</div>
    <table class="pdf-plan-legend-table" role="presentation">
        <?php foreach ($legendRows as $row) : ?>
        <tr>
            <td class="pdf-plan-legend-icon">
                <?php if ($row['icon'] !== '') : ?>
                    <img src="<?= esc($row['icon'], 'attr') ?>" alt="" width="24" height="24" style="display:block;margin:0 auto;max-height:13px;width:auto;max-width:16px;height:auto;"/>
                <?php else : ?>
                    <?php
                    $dp = max(8, min(14, (int) round($row['dot_px'] * 0.72)));
                    $st = $row['stk'];
                    $fi = $row['fil'];
                    ?>
                    <span class="pdf-plan-legend-dot" style="display:block;margin:0 auto;width:<?= $dp ?>px;height:<?= $dp ?>px;border-radius:999px;background:<?= $fi ?>;border:1.5px solid <?= $st ?>;"></span>
                <?php endif; ?>
            </td>
            <td class="pdf-plan-legend-label"><?= esc($row['lab']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

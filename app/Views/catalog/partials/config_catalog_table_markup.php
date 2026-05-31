<?php
/**
 * Tabla de catálogo (icono opcional, nombre, unidades opcional, acción modal).
 *
 * @var string                        $base
 * @var list<array<string, mixed>>    $rows
 * @var bool                          $showIconColumn
 * @var bool                          $showUnitCountColumn
 * @var bool                          $showRepeaterNameBadge
 * @var string                        $editModalTitle
 * @var string                        $rowLabelColumn
 * @var string                        $unitColumnLabel
 * @var string                        $actionColumnLabel Encabezado columna derecha (p. ej. Acción / Accion)
 * @var string                        $emptyMessage
 * @var bool                          $autoColumnWidths  Si true, sin anchos fijos (p. ej. Tipos de rack: nombre + unidades + acción)
 * @var bool                          $iconColumnSvgOnly Solo vista previa SVG (sin icono Bootstrap)
 * @var string                        $iconColumnHeader  Texto th de la columna icono
 */
$base                  = trim((string) ($base ?? ''), '/');
$rows                  = is_array($rows ?? null) ? $rows : [];
$showIconColumn        = ! empty($showIconColumn ?? false);
$showUnitCountColumn   = ! empty($showUnitCountColumn ?? false);
$showRepeaterNameBadge = ($showRepeaterNameBadge ?? true) !== false;
$autoColumnWidths      = ! empty($autoColumnWidths ?? false);
$editModalTitle        = (string) ($editModalTitle ?? 'Editar');
$rowLabelColumn        = (string) ($rowLabelColumn ?? 'Nombre');
$unitColumnLabel       = (string) ($unitColumnLabel ?? 'Cantidad de unidades');
$actionColumnLabel     = (string) ($actionColumnLabel ?? 'Acción');
$emptyMessage          = (string) ($emptyMessage ?? 'No hay registros. Agrega uno con el botón «+» de la parte superior.');
$iconColumnSvgOnly     = ! empty($iconColumnSvgOnly ?? false);
$iconColumnHeader      = (string) ($iconColumnHeader ?? 'Icono');
$colCount              = ($showIconColumn ? 1 : 0) + 1 + ($showUnitCountColumn ? 1 : 0) + 1;
$tableClass            = 'table table-hover align-middle mb-0 config-catalog-table'
    . ($autoColumnWidths ? ' config-catalog-table--auto' : '')
    . ($showIconColumn ? ' config-catalog-table--with-icon-column' : '');
?>
<div class="table-responsive">
    <table class="<?= esc($tableClass, 'attr') ?>">
        <thead class="table-light">
        <tr>
            <?php if ($showIconColumn) : ?>
                <th class="config-catalog-col-icono text-secondary text-nowrap"><?= esc($iconColumnHeader) ?></th>
            <?php endif; ?>
            <th class="config-catalog-col-nombre"><?= esc($rowLabelColumn) ?></th>
            <?php if ($showUnitCountColumn) : ?>
                <th class="text-secondary config-catalog-col-unidades"><?= esc($unitColumnLabel) ?></th>
            <?php endif; ?>
            <th class="text-end text-secondary config-catalog-col-accion"><?= esc($actionColumnLabel) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php if ($rows === []) : ?>
            <tr>
                <td colspan="<?= (string) (int) $colCount ?>" class="text-muted py-4 text-center"><?= esc($emptyMessage) ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $r) : ?>
                <?php
                $rid  = (int) ($r['id'] ?? 0);
                $name = (string) ($r['name'] ?? '');
                $edit = $base !== '' && $rid > 0 ? site_url($base . '/' . $rid . '/editar') : '#';
                $colorCatalog = trim((string) ($r['color'] ?? ''));
                $ibRaw = trim((string) ($r['icon_bootstrap'] ?? ''));
                $isRaw = trim((string) ($r['icon_svg'] ?? ''));
                $ibClass = $ibRaw === '' ? '' : (preg_match('/^bi[-\\s]/i', $ibRaw) ? $ibRaw : 'bi-' . preg_replace('/^bi-?/i', '', $ibRaw));
                $isHttp = $isRaw !== '' && preg_match('#^https?://#i', $isRaw);
                $isUpload = $isRaw !== '' && preg_match('#^uploads/(equipo-icons|barra-icons|duct-type-icons|rack-type-icons)/[a-zA-Z0-9._-]+\.svg$#i', $isRaw);
                $isSvgInline = $isRaw !== '' && str_contains($isRaw, '<svg');
                $showRepBadge = $showIconColumn && $showRepeaterNameBadge && ((int) ($r['is_repetidor'] ?? 0) === 1);
                $units = (int) ($r['unit_count'] ?? 0);
                ?>
                <tr>
                    <?php if ($showIconColumn) : ?>
                        <td class="config-catalog-col-icono text-secondary align-middle">
                            <?php if ($colorCatalog !== '' && preg_match('/^#[0-9A-Fa-f]{6}$/', $colorCatalog)) : ?>
                                <span class="d-inline-block rounded border border-secondary-subtle flex-shrink-0"
                                      style="width:22px;height:22px;background:<?= esc(strtolower($colorCatalog), 'attr') ?>"
                                      title="Color"></span>
                            <?php elseif ($isUpload) : ?>
                                <img src="<?= esc(upload_url($isRaw), 'attr') ?>" alt="" width="22" height="22" class="d-block" loading="lazy" style="object-fit:contain">
                            <?php elseif ($isHttp && preg_match('#\\.svg(\\?[^#]*)?(#.*)?$#i', $isRaw)) : ?>
                                <img src="<?= esc($isRaw, 'attr') ?>" alt="" width="22" height="22" class="d-block" loading="lazy" style="object-fit:contain">
                            <?php elseif ($isSvgInline) : ?>
                                <span class="badge rounded-pill text-bg-secondary" title="SVG embebido">SVG</span>
                            <?php elseif (! $iconColumnSvgOnly && $ibClass !== '') : ?>
                                <i class="<?= esc($ibClass, 'attr') ?>" style="font-size:1.25rem" aria-hidden="true"></i>
                            <?php else : ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="config-catalog-col-nombre">
                        <?= esc($name) ?>
                        <?php if ($showRepBadge) : ?>
                            <span class="badge rounded-pill text-bg-secondary ms-1 align-middle" title="Aparece en el catálogo Wi‑Fi del plano">Wi‑Fi</span>
                        <?php endif; ?>
                    </td>
                    <?php if ($showUnitCountColumn) : ?>
                        <td class="config-catalog-col-unidades"><?= $units > 0 ? esc((string) $units) : '—' ?></td>
                    <?php endif; ?>
                    <td class="text-end config-catalog-col-accion">
                        <button type="button" class="btn btn-sm btn-light border"
                                data-config-modal-url="<?= esc($edit) ?>"
                                data-config-modal-title="<?= esc($editModalTitle) ?>"
                                title="Editar">
                            <i class="bi bi-gear" aria-hidden="true"></i><span class="visually-hidden">Editar</span>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

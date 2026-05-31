<?php
/**
 * Listado estándar de catálogos en Configuración (nombre + acción en modal).
 *
 * @var string               $title           Título de página (H1)
 * @var list<array<string, mixed>> $rows    Filas con al menos id y name
 * @var string               $basePath        URI base sin slash inicial (p. ej. admin/configuracion/arquitectos)
 * @var string               $newModalTitle   Título del modal de alta
 * @var string               $editModalTitle  Título del modal de edición
 * @var string               $newButtonTitle   Atributo title del botón + (p. ej. Nuevo / Nueva)
 * @var string               $rowLabelColumn   Encabezado primera columna (p. ej. Nombre, Marca)
 * @var bool                 $showIconColumn   Si true, primera columna = vista previa de icono (equipos)
 * @var bool                 $showRepeaterNameBadge Si true, muestra el badge «Wi‑Fi» junto al nombre cuando is_repetidor (p. ej. listado Equipos WiFi)
 * @var bool                 $showUnitCountColumn   Columna «Cantidad de unidades» (p. ej. Configuración → Tipos de rack)
 * @var bool                 $iconColumnSvgOnly     Si true, columna icono = solo SVG (sin Bootstrap Icons), p. ej. Equipos de red
 * @var string               $iconColumnHeader      Encabezado columna icono (por defecto «Icono»)
 */
$base             = trim((string) ($basePath ?? ''), '/');
$rows             = is_array($rows ?? null) ? $rows : [];
$newUrl           = $base !== '' ? site_url($base . '/nuevo') : '#';
$newModalTitle    = (string) ($newModalTitle ?? '');
$editModalTitle   = (string) ($editModalTitle ?? '');
$newButtonTitle   = (string) ($newButtonTitle ?? 'Nuevo');
$rowLabelColumn   = (string) ($rowLabelColumn ?? 'Nombre');
$showIconColumn   = ! empty($showIconColumn ?? false);
$showUnitCountColumn = ! empty($showUnitCountColumn ?? false);
$showRepeaterNameBadge = ($showRepeaterNameBadge ?? true) !== false;
$iconColumnSvgOnly     = ! empty($iconColumnSvgOnly ?? false);
$iconColumnHeader      = (string) ($iconColumnHeader ?? 'Icono');
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($title) ?></h1>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <button type="button" class="btn btn-sm btn-outline-secondary text-secondary"
                data-config-modal-url="<?= esc($newUrl) ?>"
                data-config-modal-title="<?= esc($newModalTitle) ?>"
                title="<?= esc($newButtonTitle) ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i><span class="visually-hidden"><?= esc($newButtonTitle) ?></span>
        </button>
    </div>
</div>

<div class="card shadow-sm overflow-hidden">
    <?= view('catalog/partials/config_catalog_table_markup', [
        'base'                  => $base,
        'rows'                  => $rows,
        'showIconColumn'        => $showIconColumn,
        'showUnitCountColumn'   => $showUnitCountColumn,
        'showRepeaterNameBadge' => $showRepeaterNameBadge,
        'iconColumnSvgOnly'     => $iconColumnSvgOnly,
        'iconColumnHeader'      => $iconColumnSvgOnly ? 'SVG' : $iconColumnHeader,
        'editModalTitle'        => $editModalTitle,
        'rowLabelColumn'        => $rowLabelColumn,
        'unitColumnLabel'       => 'Cantidad de unidades',
        'emptyMessage'          => 'No hay registros. Agrega uno con el botón «+» de la parte superior.',
    ], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>

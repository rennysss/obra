<?php
/**
 * @var list<array<string, mixed>> $rackTypes
 * @var string                     $basePath
 */
$base = trim((string) ($basePath ?? ''), '/');
$rows = is_array($rackTypes ?? null) ? $rackTypes : [];
$newUrl = $base !== '' ? site_url($base . '/nuevo') : '#';
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Tipos de rack</h1>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <button type="button" class="btn btn-sm btn-outline-secondary text-secondary"
                data-config-modal-url="<?= esc($newUrl) ?>"
                data-config-modal-title="<?= esc('Nuevo tipo de rack') ?>"
                title="Nuevo">
            <i class="bi bi-plus-lg" aria-hidden="true"></i><span class="visually-hidden">Nuevo</span>
        </button>
    </div>
</div>

<div class="card shadow-sm overflow-hidden">
    <?= view('catalog/partials/config_catalog_table_markup', [
        'base'                  => $base,
        'rows'                  => $rows,
        'showIconColumn'        => false,
        'showUnitCountColumn'   => true,
        'showRepeaterNameBadge' => false,
        'autoColumnWidths'      => true,
        'editModalTitle'        => 'Editar tipo de rack',
        'rowLabelColumn'        => 'Nombre',
        'unitColumnLabel'       => 'Cantidad',
        'actionColumnLabel'     => 'Accion',
        'emptyMessage'          => 'No hay tipos de rack. Agrega uno con el botón «+» de la parte superior.',
    ], ['saveData' => false]) ?>
</div>
<?= $this->endSection() ?>

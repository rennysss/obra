<?php
$edit = isset($type) && is_array($type);
$action = $edit
    ? site_url('admin/configuracion/rack/' . (int) $type['id'] . '/editar')
    : site_url('admin/configuracion/rack/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($type['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
$unitOld = old('unit_count');
$unitVal = $unitOld !== null ? (int) $unitOld : ($edit ? (int) ($type['unit_count'] ?? 42) : 42);
if ($unitVal < 1) {
    $unitVal = 42;
}
$flashErrors = session()->getFlashdata('errors');
$errorsArr   = is_array($flashErrors) ? $flashErrors : [];
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/rack') ?>">Volver a Tipos de rack</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar tipo de rack' : 'Nuevo tipo de rack' ?></h1>
        <?= view('catalog/partials/modal_rack_type_form', array_merge([
            'formAction'   => $action,
            'name'         => old('name', $edit ? (string) $type['name'] : ''),
            'iconSvg'      => $edit ? (string) ($type['icon_svg'] ?? '') : '',
            'unitCount'    => $unitVal,
            'activeVal'    => $activeVal,
            'estatus_hint' => 'Los tipos inactivos no se ofrecen en listados que solo muestran equipamiento activo.',
            'errors'       => $errorsArr,
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/rack/' . (int) $type['id'] . '/eliminar'),
            'deleteName' => (string) $type['name'],
        ] : []), ['saveData' => false]) ?>
    </div>
</div>
<?= $this->endSection() ?>

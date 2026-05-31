<?php
$edit = isset($tipo) && is_array($tipo);
$action = $edit
    ? site_url('admin/configuracion/tipos-ducteria/' . (int) $tipo['id'] . '/editar')
    : site_url('admin/configuracion/tipos-ducteria/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($tipo['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
$nameVal  = old('name', $edit ? (string) $tipo['name'] : '');
$colorVal = old('color', $edit ? (string) ($tipo['color'] ?? '#F97316') : '#F97316');
if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $colorVal) !== 1) {
    $colorVal = '#F97316';
}
$errs = session()->getFlashdata('errors');
$errs = is_array($errs) ? $errs : [];
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/tipos-ducteria') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 560px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar material de ductería' : 'Nuevo material de ductería' ?></h1>
        <?= view('catalog/partials/modal_ducteria_form', array_merge([
            'formAction'   => $action,
            'name'         => (string) $nameVal,
            'color'        => strtolower((string) $colorVal),
            'activeVal'    => $activeVal,
            'estatus_hint' => '',
            'errors'       => $errs,
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/tipos-ducteria/' . (int) $tipo['id'] . '/eliminar'),
            'deleteName' => (string) $tipo['name'],
        ] : [
            'deleteUrl'  => '',
            'deleteName' => '',
        ])) ?>
    </div>
</div>
<?= $this->endSection() ?>

<?php
$edit = isset($tipo) && is_array($tipo);
$action = $edit
    ? site_url('admin/configuracion/tipos-contrato-internet/' . (int) $tipo['id'] . '/editar')
    : site_url('admin/configuracion/tipos-contrato-internet/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($tipo['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/tipos-contrato-internet') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar tipo de contrato' : 'Nuevo tipo de contrato' ?></h1>
        <?= view('catalog/partials/modal_name_active_form', array_merge([
            'formAction'   => $action,
            'name'         => old('name', $edit ? (string) $tipo['name'] : ''),
            'activeVal'    => $activeVal,
            'estatus_hint' => '',
            'errors'       => [],
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/tipos-contrato-internet/' . (int) $tipo['id'] . '/eliminar'),
            'deleteName' => (string) $tipo['name'],
        ] : [])) ?>
    </div>
</div>
<?= $this->endSection() ?>

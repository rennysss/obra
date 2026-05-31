<?php
$edit = isset($architect) && is_array($architect);
$action = $edit
    ? site_url('admin/configuracion/arquitectos/' . (int) $architect['id'] . '/editar')
    : site_url('admin/configuracion/arquitectos/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($architect['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/arquitectos') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar arquitecto' : 'Nuevo arquitecto' ?></h1>
        <?= view('catalog/partials/modal_name_active_form', array_merge([
            'formAction'   => $action,
            'name'         => old('name', $edit ? (string) $architect['name'] : ''),
            'activeVal'    => $activeVal,
            'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
            'errors'       => [],
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/arquitectos/' . (int) $architect['id'] . '/eliminar'),
            'deleteName' => (string) $architect['name'],
        ] : [])) ?>
    </div>
</div>
<?= $this->endSection() ?>

<?php
$edit = isset($site_manager) && is_array($site_manager);
$action = $edit
    ? site_url('admin/configuracion/responsables/' . (int) $site_manager['id'] . '/editar')
    : site_url('admin/configuracion/responsables/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($site_manager['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/responsables') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar responsable' : 'Nuevo responsable' ?></h1>
        <?= view('catalog/partials/modal_name_active_form', array_merge([
            'formAction'   => $action,
            'name'         => old('name', $edit ? (string) $site_manager['name'] : ''),
            'activeVal'    => $activeVal,
            'estatus_hint' => 'Los inactivos no aparecen en el alta de proyectos.',
            'errors'       => [],
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/responsables/' . (int) $site_manager['id'] . '/eliminar'),
            'deleteName' => (string) $site_manager['name'],
        ] : [])) ?>
    </div>
</div>
<?= $this->endSection() ?>

<?php
$edit = isset($ambiente) && is_array($ambiente);
$action = $edit
    ? site_url('admin/configuracion/ambientes/' . (int) $ambiente['id'] . '/editar')
    : site_url('admin/configuracion/ambientes/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($ambiente['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/ambientes') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar ambiente' : 'Nuevo ambiente' ?></h1>
        <?= view('catalog/partials/modal_name_active_form', array_merge([
            'formAction'   => $action,
            'name'         => old('name', $edit ? (string) $ambiente['name'] : ''),
            'activeVal'    => $activeVal,
            'estatus_hint' => '',
            'errors'       => [],
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/ambientes/' . (int) $ambiente['id'] . '/eliminar'),
            'deleteName' => (string) $ambiente['name'],
        ] : [])) ?>
    </div>
</div>
<?= $this->endSection() ?>

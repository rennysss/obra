<?php
$edit = isset($marca) && is_array($marca);
$action = $edit
    ? site_url('admin/configuracion/marcas/' . (int) $marca['id'] . '/editar')
    : site_url('admin/configuracion/marcas/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($marca['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/configuracion/marcas') ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar marca' : 'Nueva marca' ?></h1>
        <?= view('catalog/partials/modal_name_active_form', array_merge([
            'formAction'     => $action,
            'name'           => old('name', $edit ? (string) $marca['name'] : ''),
            'activeVal'      => $activeVal,
            'estatus_hint'   => 'Las marcas inactivas no aparecen en el alta de proyectos.',
            'errors'         => [],
            'nameFieldLabel' => 'Marca',
        ], $edit ? [
            'deleteUrl'  => site_url('admin/configuracion/marcas/' . (int) $marca['id'] . '/eliminar'),
            'deleteName' => (string) $marca['name'],
        ] : [])) ?>
    </div>
</div>
<?= $this->endSection() ?>

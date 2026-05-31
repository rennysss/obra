<?php
$catalogBase = trim((string) ($catalogBase ?? 'admin/configuracion/barras'), '/');
$edit = isset($barra) && is_array($barra);
$action = $edit
    ? site_url($catalogBase . '/' . (int) $barra['id'] . '/editar')
    : site_url($catalogBase . '/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($barra['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
$nameVal = old('name', $edit ? (string) $barra['name'] : '');
$colorOld = old('color');
$colorVal = is_string($colorOld) && preg_match('/^#[0-9A-Fa-f]{6}$/', trim($colorOld)) === 1
    ? strtolower(trim($colorOld))
    : ($edit ? (preg_match('/^#[0-9A-Fa-f]{6}$/', trim((string) ($barra['color'] ?? ''))) === 1
        ? strtolower(trim((string) ($barra['color'] ?? '')))
        : '#475569') : '#475569');
$errs = session()->getFlashdata('errors');
$errs = is_array($errs) ? $errs : [];
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url($catalogBase) ?>">Volver al listado</a>
</div>
<div class="card shadow-sm" style="max-width: 560px;">
    <div class="card-body p-4">
        <h1 class="h4 mb-3"><?= $edit ? 'Editar barra' : 'Nueva barra' ?></h1>
        <?= view('catalog/partials/modal_barra_form', [
            'formAction'   => $action,
            'name'         => (string) $nameVal,
            'color'        => (string) $colorVal,
            'activeVal'    => $activeVal,
            'estatus_hint' => '',
            'errors'       => $errs,
        ] + ($edit ? [
            'deleteUrl'  => site_url($catalogBase . '/' . (int) $barra['id'] . '/eliminar'),
            'deleteName' => (string) $barra['name'],
        ] : [
            'deleteUrl'  => '',
            'deleteName' => '',
        ])) ?>
    </div>
</div>
<?= $this->endSection() ?>

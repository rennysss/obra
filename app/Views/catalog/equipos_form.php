<?php
$catalogBase = trim((string) ($catalogBase ?? 'admin/configuracion/equipos'), '/');
$isRedCatalog = str_contains($catalogBase, 'equipos-instalacion');
$wifiCatalogOnly = ! empty($wifiCatalogOnly ?? false);
$cctvCatalogOnly = ! empty($cctvCatalogOnly ?? false);
$posCatalogOnly  = ! empty($posCatalogOnly ?? false);
$edit = isset($equipo) && is_array($equipo);
$action = $edit
    ? site_url($catalogBase . '/' . (int) $equipo['id'] . '/editar')
    : site_url($catalogBase . '/nuevo');
$actOld = old('active');
if ($actOld === null) {
    $activeVal = $edit ? (((int) ($equipo['active'] ?? 1)) === 1 ? '1' : '0') : '1';
} else {
    $activeVal = ($actOld === '1' || $actOld === 1 || $actOld === true) ? '1' : '0';
}
$nameVal = old('name', $edit ? (string) $equipo['name'] : '');
$iconSvgVal = old('icon_svg', $edit ? (string) ($equipo['icon_svg'] ?? '') : '');
$repOld = old('is_repetidor');
if ($repOld === null) {
    if ($edit) {
        $isRepVal = ((int) ($equipo['is_repetidor'] ?? 0)) === 1 ? '1' : '0';
    } elseif ($wifiCatalogOnly) {
        $isRepVal = '1';
    } else {
        $isRepVal = '0';
    }
} else {
    $isRepVal = ($repOld === '1' || $repOld === 1 || $repOld === true) ? '1' : '0';
}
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
        <h1 class="h4 mb-3"><?php
            if ($wifiCatalogOnly) {
                echo $edit ? 'Editar equipo WiFi' : 'Nuevo equipo WiFi';
            } elseif ($cctvCatalogOnly) {
                echo $edit ? 'Editar equipo CCTV' : 'Nuevo equipo CCTV';
            } elseif ($isRedCatalog) {
                echo $edit ? 'Editar equipo de red' : 'Nuevo equipo de red';
            } else {
                echo $edit ? 'Editar equipo' : 'Nuevo equipo';
            }
        ?></h1>
        <?= view('catalog/partials/modal_equipo_form', [
            'formAction'        => $action,
            'name'              => (string) $nameVal,
            'iconSvg'           => (string) $iconSvgVal,
            'activeVal'         => $activeVal,
            'isRepetidor'       => $isRepVal,
            'wifiCatalogOnly'   => $wifiCatalogOnly,
            'cctvCatalogOnly'   => $cctvCatalogOnly,
            'posCatalogOnly'    => $posCatalogOnly,
            'redCatalogOnly'    => $isRedCatalog,
            'estatus_hint'      => '',
            'errors'            => $errs,
        ] + ($edit ? [
            'deleteUrl'  => site_url($catalogBase . '/' . (int) $equipo['id'] . '/eliminar'),
            'deleteName' => (string) $equipo['name'],
        ] : [
            'deleteUrl'  => '',
            'deleteName' => '',
        ])) ?>
    </div>
</div>
<?= $this->endSection() ?>

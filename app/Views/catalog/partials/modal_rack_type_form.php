<?php
/**
 * Formulario tipo de rack (Configuración → Tipos de rack): nombre, icono SVG, unidades U, estatus.
 *
 * @var string $formAction
 * @var string $name
 * @var string $iconSvg
 * @var int|string $unitCount
 * @var string $activeVal
 * @var string $estatus_hint
 * @var array<string, list<string>|string> $errors
 * @var string $deleteUrl
 * @var string $deleteName
 */
$errors    = is_array($errors ?? null) ? $errors : [];
$name      = (string) ($name ?? '');
$iconSvg   = (string) ($iconSvg ?? '');
$unitCount = (string) (int) ($unitCount ?? 42);
if ($unitCount === '0') {
    $unitCount = '42';
}
$activeVal = ((string) ($activeVal ?? '1')) === '0' ? '0' : '1';
$estatus_hint = (string) ($estatus_hint ?? '');
$deleteUrl    = trim((string) ($deleteUrl ?? ''));
$deleteName   = (string) ($deleteName ?? '');
$isStoredSvgUpload = $iconSvg !== '' && preg_match('#^uploads/rack-type-icons/[a-zA-Z0-9._-]+\.svg$#i', $iconSvg);
?>
<?php if ($errors !== []) : ?>
    <div class="alert alert-danger py-2 small mb-3" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $msg) : ?>
                <li><?= esc(is_array($msg) ? implode(' ', $msg) : (string) $msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="<?= esc($formAction) ?>" class="config-modal-create-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="config_modal_name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" name="name" id="config_modal_name" class="form-control" required maxlength="191"
               value="<?= esc($name) ?>" autocomplete="off" autofocus>
    </div>
    <div class="mb-3">
        <label for="rack_unit_count" class="form-label">Cantidad (U) <span class="text-danger">*</span></label>
        <input type="number" name="unit_count" id="rack_unit_count" class="form-control" required min="1" max="52"
               value="<?= esc($unitCount) ?>">
        <p class="form-text small text-muted mb-0">Altura del rack en unidades de rack (1 a 52 U).</p>
    </div>
    <div class="mb-3">
        <span class="form-label d-block">Icono SVG</span>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <input type="file" name="icon_svg_upload" id="rack_icon_svg_upload" class="visually-hidden"
                   accept=".svg,image/svg+xml" tabindex="-1">
            <label for="rack_icon_svg_upload" class="btn btn-outline-secondary btn-sm mb-0">Elegir archivo…</label>
            <span class="small text-secondary" id="rack_svg_file_hint" data-empty="Ningún archivo seleccionado">Ningún archivo seleccionado</span>
        </div>
        <?php if ($isStoredSvgUpload) : ?>
            <p class="small text-secondary mb-0 mt-2">
                Icono actual: <a href="<?= esc(upload_url($iconSvg), 'attr') ?>" target="_blank" rel="noopener noreferrer">Ver SVG</a>
                (sube otro archivo para reemplazar el actual).
            </p>
        <?php endif; ?>
    </div>
    <?= view('catalog/partials/estatus_select', [
        'activeVal'    => $activeVal,
        'fieldId'      => 'active',
        'estatus_hint' => $estatus_hint,
    ], ['saveData' => false]) ?>
    <?php if ($deleteUrl !== '') : ?>
        <div class="d-flex align-items-center gap-2 form-actions pt-1 w-100">
            <div class="catalog-modal-delete-wrap flex-shrink-0">
                <button type="button"
                        class="btn btn-danger catalog-modal-delete-btn w-100 d-inline-flex align-items-center justify-content-center"
                        data-delete-url="<?= esc($deleteUrl, 'attr') ?>"
                        data-delete-name="<?= esc($deleteName, 'attr') ?>"
                        title="Eliminar">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                    <span class="visually-hidden">Eliminar</span>
                </button>
            </div>
            <button type="submit" class="btn btn-primary ms-auto">Guardar</button>
        </div>
    <?php else : ?>
        <div class="d-flex justify-content-end form-actions pt-1 w-100">
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    <?php endif; ?>
</form>

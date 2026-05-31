<?php
/**
 * Catálogo barra: nombre, color identificador (forma en el plano con herramientas geométricas), estatus.
 *
 * @var string $formAction
 * @var string $name
 * @var string $color       Hex #RRGGBB
 * @var string $activeVal
 * @var string $estatus_hint
 * @var array  $errors
 * @var string $deleteUrl
 * @var string $deleteName
 */
$errors = is_array($errors ?? null) ? $errors : [];
$name = (string) ($name ?? '');
$colorIn = trim((string) ($color ?? '#475569'));
$colorIn = preg_match('/^#[0-9A-Fa-f]{6}$/', $colorIn) === 1 ? strtolower($colorIn) : '#475569';
$activeVal = ((string) ($activeVal ?? '1')) === '0' ? '0' : '1';
$estatus_hint = (string) ($estatus_hint ?? '');
$deleteUrl = trim((string) ($deleteUrl ?? ''));
$deleteName = (string) ($deleteName ?? '');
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
<form method="post" action="<?= esc($formAction) ?>" class="config-modal-create-form">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="config_modal_name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" name="name" id="config_modal_name" class="form-control" required maxlength="191"
               value="<?= esc($name) ?>" autocomplete="off" autofocus>
    </div>
    <div class="mb-3">
        <label for="barra_color" class="form-label">Color <span class="text-danger">*</span></label>
        <input type="color" name="color" id="barra_color" class="form-control form-control-color w-100"
               value="<?= esc($colorIn, 'attr') ?>" title="Color de la barra en el plano" required>
        <p class="small text-secondary mb-0 mt-2">
            Este color identifica la barra en el catálogo y en el plano. La forma en el lienzo se define con herramientas geométricas (sin depender de un SVG).
        </p>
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

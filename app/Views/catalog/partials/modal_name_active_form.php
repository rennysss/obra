<?php
/**
 * Formulario nombre + estatus (alta/edición catálogo), para modal o página completa.
 *
 * @var string                          $formAction
 * @var string                          $name         Valor del campo nombre
 * @var string                          $activeVal    '1' | '0'
 * @var string                          $estatus_hint Texto bajo el select (opcional)
 * @var array<string, string|list<string>> $errors Errores de validación (opcional)
 * @var string                          $deleteUrl    POST eliminar (solo edición; vacío = oculto)
 * @var string                          $deleteName     Nombre para confirmación (opcional)
 * @var string                          $nameFieldLabel Etiqueta del campo texto (p. ej. Nombre, Marca)
 */
$errors         = is_array($errors ?? null) ? $errors : [];
$name           = (string) ($name ?? '');
$activeVal      = ((string) ($activeVal ?? '1')) === '0' ? '0' : '1';
$estatus_hint   = (string) ($estatus_hint ?? '');
$deleteUrl      = trim((string) ($deleteUrl ?? ''));
$deleteName     = (string) ($deleteName ?? '');
$nameFieldLabel = (string) ($nameFieldLabel ?? 'Nombre');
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
        <label for="config_modal_name" class="form-label"><?= esc($nameFieldLabel) ?> <span class="text-danger">*</span></label>
        <input type="text" name="name" id="config_modal_name" class="form-control" required maxlength="191"
               value="<?= esc($name) ?>" autocomplete="off" autofocus>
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

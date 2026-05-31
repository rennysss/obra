<?php
/** @var string $activeVal '1' | '0' */
$activeVal = (string) ($activeVal ?? '1');
$fid        = $fieldId ?? 'active';
$hint       = $estatus_hint ?? '';
?>
<div class="mb-4">
    <label for="<?= esc($fid) ?>" class="form-label">Estatus <span class="text-danger">*</span></label>
    <select name="active" id="<?= esc($fid) ?>" class="form-select" required>
        <option value="1"<?= $activeVal === '1' ? ' selected' : '' ?>>Activo</option>
        <option value="0"<?= $activeVal === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select>
    <?php if ($hint !== '') : ?>
        <p class="form-text small text-muted mb-0"><?= esc($hint) ?></p>
    <?php endif; ?>
</div>

<?php
/**
 * Formulario equipo: nombre, icono SVG, estatus.
 *
 * @var string $formAction
 * @var string $name
 * @var string $iconSvg
 * @var string $activeVal
 * @var string $isRepetidor '0'|'1'
 * @var string $estatus_hint
 * @var array  $errors
 * @var string $deleteUrl
 * @var string $deleteName
 * @var bool   $wifiCatalogOnly Si true, repetidor fijo (sin checkbox; solo catálogo Wi‑Fi del plano)
 * @var bool   $cctvCatalogOnly Si true, sin checkbox repetidor (catálogo CCTV / cámaras en plano)
 * @var bool   $posCatalogOnly  Si true, catálogo Equipos POS (repetidores solo en Equipos WiFi)
 * @var bool   $redCatalogOnly  Si true, catálogo Equipos de red (equipos-instalacion): etiqueta «Equipo SVG», sin checkbox repetidor
 */
$errors = is_array($errors ?? null) ? $errors : [];
$name = (string) ($name ?? '');
$iconSvg = (string) ($iconSvg ?? '');
$activeVal = ((string) ($activeVal ?? '1')) === '0' ? '0' : '1';
$isRepetidor = ((string) ($isRepetidor ?? '0')) === '1' ? '1' : '0';
$wifiCatalogOnly = ! empty($wifiCatalogOnly ?? false);
$cctvCatalogOnly = ! empty($cctvCatalogOnly ?? false);
$posCatalogOnly = ! empty($posCatalogOnly ?? false);
$redCatalogOnly = ! empty($redCatalogOnly ?? false);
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
<?php
$isStoredSvgUpload = $iconSvg !== '' && preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.svg$#i', $iconSvg);
helper('rack_svg');
$equipoSvgPreviewHref = trim($iconSvg) !== '' ? rack_equipo_icon_image_href(trim($iconSvg)) : null;
?>
<form method="post" action="<?= esc($formAction) ?>" class="config-modal-create-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="config_modal_name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" name="name" id="config_modal_name" class="form-control" required maxlength="191"
               value="<?= esc($name) ?>" autocomplete="off" autofocus>
    </div>
    <div class="mb-3">
        <span class="form-label d-block"><?= $redCatalogOnly ? 'Equipo SVG' : 'Icono SVG' ?></span>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <input type="file" name="icon_svg_upload" id="equipo_icon_svg_upload" class="visually-hidden"
                   accept=".svg,image/svg+xml" tabindex="-1">
            <label for="equipo_icon_svg_upload" class="btn btn-outline-secondary btn-sm mb-0">Elegir archivo…</label>
            <span class="small text-secondary" id="equipo_svg_file_hint" data-empty="Ningún archivo seleccionado">Ningún archivo seleccionado</span>
        </div>
        <?php if ($redCatalogOnly) : ?>
            <div
                id="equipo_svg_preview_wrap"
                class="border rounded bg-body-secondary d-flex w-100 align-items-center justify-content-center mt-2 p-3<?= $equipoSvgPreviewHref === null ? ' d-none' : '' ?>"
                style="min-height:100px;overflow:hidden;box-sizing:border-box"
                role="img"
                aria-label="Vista previa del SVG"
            >
                <img
                    id="equipo_svg_preview_img"
                    src="<?= $equipoSvgPreviewHref !== null ? esc($equipoSvgPreviewHref, 'attr') : '' ?>"
                    <?php if ($equipoSvgPreviewHref !== null) : ?>
                        data-initial-src="<?= esc($equipoSvgPreviewHref, 'attr') ?>"
                    <?php endif; ?>
                    alt=""
                    class="d-block mx-auto"
                    style="object-fit:contain;max-width:100%;max-height:min(140px,28vh);width:auto;height:auto"
                    loading="lazy"
                    decoding="async"
                >
            </div>
        <?php elseif ($isStoredSvgUpload) : ?>
            <p class="small text-secondary mb-0 mt-2">
                Icono actual:
                <a href="<?= esc(upload_url($iconSvg), 'attr') ?>" target="_blank" rel="noopener noreferrer">Ver SVG</a>
                (sube otro archivo para reemplazar el actual).
            </p>
        <?php endif; ?>
    </div>
    <?php if ($wifiCatalogOnly) : ?>
        <input type="hidden" name="is_repetidor" value="1">
        <p class="small text-secondary mb-3">Este equipo se usa como <strong>repetidor Wi‑Fi</strong> en el plano (icono Wi‑Fi).</p>
    <?php elseif ($cctvCatalogOnly) : ?>
        <input type="hidden" name="is_repetidor" value="0">
        <p class="small text-secondary mb-3">Este equipo es <strong>CCTV / cámara</strong>: se coloca en el plano desde el catálogo de cámaras (misma mecánica que instalación en ductería).</p>
    <?php elseif ($posCatalogOnly) : ?>
        <input type="hidden" name="is_repetidor" value="0">
        <p class="small text-secondary mb-3">Los <strong>repetidores Wi‑Fi</strong> se dan de alta y editan en <strong>Configuración → Equipos WiFi</strong>.</p>
    <?php elseif ($redCatalogOnly) : ?>
        <input type="hidden" name="is_repetidor" value="0">
    <?php else : ?>
        <div class="form-check mb-3">
            <input type="checkbox" name="is_repetidor" value="1" id="equipo_is_repetidor" class="form-check-input"
                <?= $isRepetidor === '1' ? ' checked' : '' ?>>
            <label class="form-check-label" for="equipo_is_repetidor">Repetidor (catálogo Wi‑Fi en el plano)</label>
        </div>
    <?php endif; ?>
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

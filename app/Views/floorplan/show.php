<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('styles') ?>
<?php
$__planCssPath = FCPATH . 'assets/css/plan-view.css';
$__planCssVer  = is_file($__planCssPath) ? (string) filemtime($__planCssPath) : (string) time();
?>
<link rel="stylesheet" href="<?= base_url('assets/css/plan-view.css?v=' . $__planCssVer) ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$scaleHint = $project['scale_meters_per_pixel'] ?? null;
$scaleHint = $scaleHint !== null && $scaleHint !== '' ? (string) $scaleHint : '';
$floorplanBasename = '';
if (! empty($project['floorplan_file'])) {
    $floorplanBasename = basename((string) $project['floorplan_file']);
}
$planBarBrand = (string) ($planBarBrand ?? $project['name'] ?? '');
$planBarCity  = (string) ($planBarCity ?? '');
$planBarTitle = trim($planBarBrand . ($planBarCity !== '' ? ' · ' . $planBarCity : '') . ' — ' . ($project['name'] ?? ''));
$isDuctStudio      = ! empty($ductStudioMode);
$isCableadoStudio = ! empty($cableadoStudioMode);
$planCableadoVisorReadOnly = ! empty($planCableadoVisorReadOnly);
$planEditorReadOnly = ! empty($planEditorReadOnly);
$planInstaladorRequestMode = ! empty($planInstaladorRequestMode);
$inventoryMode    = ! empty($inventoryMode ?? false);
$barrasMode        = ! empty($barrasMode ?? false);
$isPlanAdmin       = ! empty($isPlanAdmin);
$authRoleKey       = strtolower(trim((string) ($authRoleKey ?? ($auth['role'] ?? ''))));
/** Plano estándar: colocaciones con autosave; sin botón Guardar en pie ni inspector. */
$planPlanoAutosaveOnly = ! $isDuctStudio && ! $isCableadoStudio && ! $inventoryMode && ! $barrasMode;
$planSmartphoneViewerEnabled = ! empty($planSmartphoneViewerEnabled) && ! $isDuctStudio && ! $isCableadoStudio;
$planAdminEditor = $isPlanAdmin && ! $planEditorReadOnly && ! $isDuctStudio && ! $isCableadoStudio && ! $inventoryMode && ! $barrasMode;
/** Escudo sobre el lienzo: visor, inventario y perfiles sin edición (no admin ni instalador moviendo equipos). */
$planCanvasReadOnlyShield = $planEditorReadOnly && ! $planInstaladorRequestMode;
?>
<div class="plan-app">
    <?php if ($planAdminEditor) : ?>
        <p class="plan-permission-banner plan-permission-banner--edit" id="plan-permission-banner" role="status">
            Modo edición (rol: admin) — puedes arrastrar piezas del catálogo al plano.
        </p>
    <?php elseif (! $planEditorReadOnly && $planInstaladorRequestMode) : ?>
        <p class="plan-permission-banner plan-permission-banner--request" id="plan-permission-banner" role="status">
            Rol: <strong><?= esc($authRoleKey !== '' ? $authRoleKey : 'instalador') ?></strong>.
            Puedes mover equipos existentes y solicitar cambios; añadir piezas nuevas desde el catálogo requiere rol <strong>admin</strong>.
        </p>
    <?php elseif ($planEditorReadOnly) : ?>
        <p class="plan-permission-banner plan-permission-banner--readonly" id="plan-permission-banner" role="alert">
            Solo lectura — tu rol es <strong><?= esc($authRoleKey !== '' ? $authRoleKey : 'desconocido') ?></strong>.
            Solo usuarios con rol <strong>admin</strong> pueden arrastrar equipos al plano.
            <?php if (($auth['name'] ?? '') === 'Administrador' && $authRoleKey !== 'admin') : ?>
                (Nota: «Administrador» es tu nombre de perfil, no tu rol de acceso.)
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <div class="plan-view<?= $isDuctStudio ? ' plan-view--duct-studio' : '' ?><?= $isCableadoStudio ? ' plan-view--cableado-studio' : '' ?><?= $inventoryMode ? ' plan-view--inventory' : '' ?><?= $barrasMode ? ' plan-view--barras' : '' ?><?= $planAdminEditor ? ' plan-view--admin-editor' : '' ?>" id="plan-view-root"<?= $planAdminEditor ? ' data-plan-can-edit="1"' : '' ?> data-auth-role="<?= esc($authRoleKey, 'attr') ?>">
        <?php if ($planSmartphoneViewerEnabled) : ?>
            <p class="plan-smartphone-hint" id="plan-smartphone-hint" role="status" hidden>
                Vista solo lectura: pellizca para zoom y arrastra con un dedo para mover el plano.
            </p>
        <?php endif; ?>
        <div class="plan-view__stage">
            <div class="plan-view__canvas-wrap">
                <canvas id="plan-canvas"></canvas>
            </div>
            <?php if ($planAdminEditor) : ?>
            <div
                class="plan-palette-drop-layer"
                id="plan-palette-drop-layer"
                aria-hidden="true"
                hidden
            ></div>
            <?php endif; ?>

            <?php if ($planCanvasReadOnlyShield) : ?>
            <div
                class="plan-readonly-shield"
                id="plan-readonly-shield"
                aria-hidden="true"
                title="Vista solo lectura"
            ></div>
            <?php endif; ?>

            <div class="plan-view__chrome">
            <div class="plan-floating-cluster" role="group" aria-label="Proyecto y plano">
                <div class="plan-floating-bar">
                    <div class="plan-floating-bar__project" title="<?= esc($planBarTitle) ?>">
                        <i class="bi bi-diagram-3 plan-floating-bar__ico" aria-hidden="true"></i>
                        <div class="plan-floating-bar__text-stack">
                            <span class="plan-floating-bar__brand"><?= esc($planBarBrand) ?></span>
                            <?php if ($planBarCity !== '') : ?>
                                <span class="plan-floating-bar__city"><?= esc($planBarCity) ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-down plan-floating-bar__chev" aria-hidden="true"></i>
                    </div>
                    <?php if (! $isDuctStudio && ! $isCableadoStudio && ! $planEditorReadOnly) : ?>
                        <span class="plan-floating-bar__sep" aria-hidden="true"></span>
                        <button
                            type="button"
                            class="plan-floating-bar__add"
                            id="plan-btn-open-manage"
                            aria-expanded="false"
                            aria-controls="plan-manage-panel"
                            title="Subir plano"
                            data-obra-manage-open="1"
                        >
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        </button>
                    <?php elseif ($planInstaladorRequestMode) : ?>
                        <span class="plan-floating-bar__sep" aria-hidden="true"></span>
                        <button type="button" class="plan-floating-bar__add" id="plan-instalador-request-btn" disabled title="Solicitar cambio de posición del equipo movido">
                            <i class="bi bi-send" aria-hidden="true"></i>
                            <span class="visually-hidden">Solicitar cambio de posición</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div
                class="plan-view__empty"
                id="plan-empty"
                role="status"
                <?= empty($project['floorplan_file']) ? '' : ' style="display:none"' ?>
            >
                <div>
                    <strong>No hay imagen de plano</strong><br>
                    <?php if (! $isCableadoStudio) : ?>
                        Pulsa <strong>+</strong> arriba a la izquierda y en el panel elige <strong>Subir plano</strong>.
                    <?php else : ?>
                        Sube el plano desde la vista <strong>Plano</strong> del proyecto (solo administrador).
                    <?php endif; ?>
                </div>
            </div>

            <div
                class="plan-dock plan-dock--left"
                aria-label="<?= $isCableadoStudio ? 'Vista, visibilidad de capas y zoom' : 'Vista' ?>"
            >
                <?php if (! $isDuctStudio && ! $isCableadoStudio && ! $inventoryMode) : ?>
                    <?php if ($barrasMode) : ?>
                        <button
                            type="button"
                            class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                            id="barras-equipos-toggle-visible"
                            aria-pressed="false"
                            title="Mostrar equipos POS en el plano"
                        >
                            <span class="plan-layer-toggle" aria-hidden="true">
                                <i class="bi bi-box-seam plan-layer-toggle__icon"></i>
                                <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                            </span>
                        </button>
                        <button
                            type="button"
                            class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                            id="barras-repetidores-toggle-visible"
                            aria-pressed="false"
                            title="Mostrar repetidores (Wi‑Fi) en el plano"
                        >
                            <span class="plan-layer-toggle" aria-hidden="true">
                                <i class="bi bi-wifi plan-layer-toggle__icon"></i>
                                <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                            </span>
                        </button>
                        <button
                            type="button"
                            class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                            id="barras-cctv-toggle-visible"
                            aria-pressed="false"
                            title="Mostrar equipos CCTV en el plano"
                        >
                            <span class="plan-layer-toggle" aria-hidden="true">
                                <i class="bi bi-camera-video plan-layer-toggle__icon"></i>
                                <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                            </span>
                        </button>
                    <?php elseif (! $planEditorReadOnly) : ?>
                    <button
                        type="button"
                        class="plan-view__btn-icon"
                        id="plan-btn-equipos-palette"
                        data-obra-palette-toggle="plan-btn-equipos-palette"
                        aria-expanded="false"
                        aria-controls="plan-equipos-popover"
                        title="Catálogo de equipos"
                    >
                        <i class="bi bi-box-seam" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon"
                        id="plan-btn-repetidores-palette"
                        data-obra-palette-toggle="plan-btn-repetidores-palette"
                        aria-expanded="false"
                        aria-controls="plan-repetidores-popover"
                        title="Equipos WiFi"
                    >
                        <i class="bi bi-wifi" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon"
                        id="plan-btn-cctv-palette"
                        data-obra-palette-toggle="plan-btn-cctv-palette"
                        aria-expanded="false"
                        aria-controls="plan-cctv-popover"
                        title="Equipos CCTV (cámaras)"
                    >
                        <i class="bi bi-camera-video" aria-hidden="true"></i>
                    </button>
                    <?php endif; ?>
                <?php elseif ($isDuctStudio) : ?>
                    <button
                        type="button"
                        class="plan-view__btn-icon"
                        id="plan-btn-instalacion-palette"
                        aria-expanded="false"
                        aria-controls="plan-instalacion-popover"
                        title="Material de ductería"
                    >
                        <i class="bi bi-diagram-3" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="ducteria-equipos-toggle-visible"
                        aria-pressed="false"
                        title="Mostrar equipos POS en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-box-seam plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="ducteria-repetidores-toggle-visible"
                        aria-pressed="false"
                        title="Mostrar repetidores (Wi‑Fi) en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-wifi plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="ducteria-cctv-toggle-visible"
                        aria-pressed="false"
                        title="Mostrar equipos CCTV en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-camera-video plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="ducteria-barras-toggle-visible"
                        aria-pressed="false"
                        title="Mostrar barras en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-layers plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                <?php elseif ($isCableadoStudio) : ?>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="duct-equipos-toggle-visible"
                        aria-pressed="true"
                        title="Ocultar equipos POS en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-box-seam plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="duct-repetidores-toggle-visible"
                        aria-pressed="true"
                        title="Ocultar repetidores en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-wifi plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="duct-cctv-toggle-visible"
                        aria-pressed="true"
                        title="Ocultar equipos CCTV en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-camera-video plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="plan-view__btn-icon duct-layer-panel__toggle--palette"
                        id="cableado-barras-toggle-visible"
                        aria-pressed="true"
                        title="Ocultar barras en el plano"
                    >
                        <span class="plan-layer-toggle" aria-hidden="true">
                            <i class="bi bi-layers plan-layer-toggle__icon"></i>
                            <i class="bi bi-slash-lg plan-layer-toggle__off"></i>
                        </span>
                    </button>
                <?php endif; ?>
                <button type="button" class="plan-view__btn-icon" id="btn-fullscreen" title="Pantalla completa">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                </button>
                <div class="plan-dock__zoom" role="group" aria-label="Zoom">
                    <button type="button" id="btn-zoom-in" title="Acercar">+</button>
                    <button type="button" id="btn-zoom-out" title="Alejar">−</button>
                </div>
            </div>

            <nav class="plan-dock plan-dock--center" aria-label="Herramientas">
                <button type="button" class="plan-tool plan-tool--active" data-plan-tool="select" title="Seleccionar">
                    <i class="bi bi-cursor" aria-hidden="true"></i>
                </button>
                <button type="button" class="plan-tool" data-plan-tool="pan" title="Mover vista (arrastrar fondo)">
                    <i class="bi bi-hand-index" aria-hidden="true"></i>
                </button>
                <?php if (! $isDuctStudio && ! $isCableadoStudio) : ?>
                    <?php if (! $planEditorReadOnly) : ?>
                    <?php if ($barrasMode) : ?>
                        <span class="plan-tool__divider" aria-hidden="true"></span>
                        <button type="button" class="plan-tool" id="btn-plan-barras-undo" title="Deshacer último cambio (Ctrl/Cmd+Z)" disabled aria-disabled="true">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </button>
                        <span class="plan-tool__divider" aria-hidden="true"></span>
                        <button type="button" class="plan-tool plan-barras-shape-tool" data-barras-shape="semicircle" title="Semicírculo — arrastra">
                            <i class="bi bi-circle-half" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="plan-tool plan-barras-shape-tool" data-barras-shape="roundrect" title="Rectangular con esquinas redondeadas — arrastra">
                            <i class="bi bi-app-indicator" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="plan-tool plan-barras-shape-tool" data-barras-shape="circle" title="Redonda — arrastra">
                            <i class="bi bi-circle" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="plan-tool plan-barras-shape-tool" data-barras-shape="lshape" title="Forma L — arrastra">
                            <i class="bi bi-layout-sidebar-inset-reverse" aria-hidden="true"></i>
                        </button>
                    <?php else : ?>
                        <span class="plan-tool__divider" aria-hidden="true"></span>
                        <button type="button" class="plan-tool" id="btn-plan-rotate-ccw" title="Girar 15° antihorario (zona o barra)">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="plan-tool" id="btn-plan-rotate-cw" title="Girar 15° horario (zona o barra)">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                        </button>
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($isDuctStudio) : ?>
                    <span class="plan-tool__divider" aria-hidden="true"></span>
                    <button type="button" class="plan-tool" id="btn-plan-ducteria-undo" title="Deshacer último cambio (Ctrl/Cmd+Z)" disabled aria-disabled="true">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </button>
                    <span class="plan-tool__divider" aria-hidden="true"></span>
                    <button type="button" class="plan-tool plan-ducteria-shape-tool" data-ducteria-shape="line" title="Pluma (P) — clic = ancla; otro clic = cierra el segmento y avanza al siguiente (Shift = horizontal/vertical/45°; Esc/Enter/doble clic cierran el trazo; clic en extremo existente hereda el material y crea un nodo)">
                        <i class="bi bi-slash-lg" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="plan-tool plan-ducteria-shape-tool" data-ducteria-shape="roundrect" title="Rectángulo con esquinas redondeadas — arrastra (mantén Shift para cuadrado)">
                        <i class="bi bi-app-indicator" aria-hidden="true"></i>
                    </button>
                <?php endif; ?>
            </nav>

            <aside class="plan-inspector plan-inspector--hidden" id="plan-inspector" aria-label="Elemento seleccionado">
                <h4 id="plan-insp-title">Zona seleccionada</h4>
                <label for="plan-insp-label" id="plan-insp-label-caption">Nombre</label>
                <input type="text" id="plan-insp-label" autocomplete="off" maxlength="120">
                <div class="plan-insp-row-barra mt-2" id="plan-insp-row-barra" hidden>
                    <label for="plan-insp-barra-nodos">Cantidad de nodos</label>
                    <input
                        type="number"
                        id="plan-insp-barra-nodos"
                        class="form-control form-control-sm"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        autocomplete="off"
                        title="Número de nodos de la barra en el plano"
                    >
                </div>
                <div class="plan-insp-row-inventory mt-2" id="plan-insp-row-inventory" hidden>
                    <label for="plan-insp-alias">Alias del equipo</label>
                    <input type="text" id="plan-insp-alias" class="form-control form-control-sm" maxlength="191" autocomplete="off">
                    <label for="plan-insp-serial" class="mt-2">Número de serie del equipo</label>
                    <input type="text" id="plan-insp-serial" class="form-control form-control-sm" maxlength="191" autocomplete="off">
                </div>
                <div class="plan-insp-row-angle mt-2" id="plan-insp-row-angle" hidden>
                    <label for="plan-insp-angle">Ángulo en el plano (°)</label>
                    <input
                        type="number"
                        id="plan-insp-angle"
                        class="form-control form-control-sm"
                        step="1"
                        autocomplete="off"
                        title="Grados: usa el asa de giro en el lienzo o escribe el valor (negativo = antihorario)"
                    >
                </div>
                <div class="plan-insp-row-roundrect mt-2" id="plan-insp-row-roundrect" hidden>
                    <label class="form-label small mb-1">Redondeo por esquina (px en el plano)</label>
                    <p class="small text-muted mb-2">0 = esquina recta. Los valores se escalan con el tamaño de la forma.</p>
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="plan-insp-roundrect-tl" class="small text-muted">Sup. izq.</label>
                            <input
                                type="number"
                                id="plan-insp-roundrect-tl"
                                class="form-control form-control-sm"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                autocomplete="off"
                                title="Radio esquina superior izquierda"
                            >
                        </div>
                        <div class="col-6">
                            <label for="plan-insp-roundrect-tr" class="small text-muted">Sup. der.</label>
                            <input
                                type="number"
                                id="plan-insp-roundrect-tr"
                                class="form-control form-control-sm"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                autocomplete="off"
                                title="Radio esquina superior derecha"
                            >
                        </div>
                        <div class="col-6">
                            <label for="plan-insp-roundrect-br" class="small text-muted">Inf. der.</label>
                            <input
                                type="number"
                                id="plan-insp-roundrect-br"
                                class="form-control form-control-sm"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                autocomplete="off"
                                title="Radio esquina inferior derecha"
                            >
                        </div>
                        <div class="col-6">
                            <label for="plan-insp-roundrect-bl" class="small text-muted">Inf. izq.</label>
                            <input
                                type="number"
                                id="plan-insp-roundrect-bl"
                                class="form-control form-control-sm"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                autocomplete="off"
                                title="Radio esquina inferior izquierda"
                            >
                        </div>
                    </div>
                </div>
                <div class="row-2" id="plan-insp-row-counters">
                    <div>
                        <label for="plan-insp-c1">Contador 1</label>
                        <input type="number" id="plan-insp-c1" min="0" step="1">
                    </div>
                    <div>
                        <label for="plan-insp-c2">Contador 2</label>
                        <input type="number" id="plan-insp-c2" min="0" step="1">
                    </div>
                </div>
                <p class="muted" id="plan-insp-foot">Los valores azul / gris del marcador. Los cambios se guardan solos al mover o editar.</p>
                <?php if (! $planPlanoAutosaveOnly && ! (($isCableadoStudio && $planCableadoVisorReadOnly) || $planEditorReadOnly)) : ?>
                <button type="button" class="btn btn-sm btn-primary w-100 mt-2" id="plan-insp-save-server">
                    <?= $inventoryMode ? 'Guardar' : 'Guardar posiciones' ?>
                </button>
                <?php endif; ?>
            </aside>

            <?php if ($barrasMode && ! $planEditorReadOnly) : ?>
                <div
                    class="modal fade"
                    id="modal-barra-forma-tipo"
                    tabindex="-1"
                    aria-labelledby="modal-barra-forma-tipo-title"
                    aria-hidden="true"
                    data-bs-backdrop="static"
                    data-bs-keyboard="false"
                >
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modal-barra-forma-tipo-title">¿Qué barra es esta?</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                <p class="text-muted small mb-3" id="modal-barra-forma-hint">
                                    Elige el tipo según <strong>Configuración → Barras</strong> e indica cuántos nodos tendrá en este plano.
                                </p>
                                <label for="modal-barra-forma-select" class="form-label">Tipo de barra</label>
                                <select id="modal-barra-forma-select" class="form-select" required>
                                    <option value="">— Selecciona una opción —</option>
                                    <?php foreach (($barrasCatalog ?? []) as $br) : ?>
                                        <?php
                                        $bid = (int) ($br['id'] ?? 0);
                                        $bname = (string) ($br['name'] ?? '');
                                        ?>
                                        <?php if ($bid > 0 && $bname !== '') : ?>
                                            <option value="<?= $bid ?>"><?= esc($bname) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <label for="modal-barra-forma-nodos" class="form-label mt-3">Cantidad de nodos</label>
                                <input
                                    type="number"
                                    id="modal-barra-forma-nodos"
                                    class="form-control"
                                    min="0"
                                    step="1"
                                    value="0"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    title="Nodos de esta barra en el plano"
                                >
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="modal-barra-forma-cancel">
                                    Cancelar
                                </button>
                                <button type="button" class="btn btn-primary" id="modal-barra-forma-confirm">Confirmar</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isDuctStudio) : ?>
                <div
                    class="modal fade"
                    id="modal-ducteria-forma-tipo"
                    tabindex="-1"
                    aria-labelledby="modal-ducteria-forma-tipo-title"
                    aria-hidden="true"
                    data-bs-backdrop="static"
                    data-bs-keyboard="false"
                >
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modal-ducteria-forma-tipo-title">¿Qué material de ductería es este?</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                <p class="text-muted small mb-3">
                                    Elige el material según <strong>Configuración → Material de ductería</strong>. El color del trazo será el del catálogo.
                                </p>
                                <label for="modal-ducteria-forma-select" class="form-label">Material de ductería</label>
                                <select id="modal-ducteria-forma-select" class="form-select" required>
                                    <option value="">— Selecciona una opción —</option>
                                    <?php foreach (($materialDucteriaCatalog ?? []) as $mt) : ?>
                                        <?php
                                        $mid = (int) ($mt['id'] ?? 0);
                                        $mname = (string) ($mt['name'] ?? '');
                                        ?>
                                        <?php if ($mid > 0 && $mname !== '') : ?>
                                            <option value="<?= $mid ?>"><?= esc($mname) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="modal-ducteria-forma-cancel" title="Guardar sin material; podrás asignarlo después">
                                    Omitir
                                </button>
                                <button type="button" class="btn btn-primary" id="modal-ducteria-forma-confirm">Confirmar</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (! $barrasMode && ! $planEditorReadOnly) : ?>
            <div
                class="plan-barras-popover plan-equipos-popover"
                id="plan-equipos-popover"
                role="region"
                aria-label="Equipos POS para arrastrar al plano"
                hidden
            >
                <div class="plan-barras-popover__head">
                    <div class="plan-barras-popover__head-row">
                        <div class="plan-barras-popover__head-text">
                            <span class="plan-barras-popover__title">Equipos POS</span>
                            <span class="plan-barras-popover__hint plan-barras-popover__hint--pointer">Arrastra al plano</span>
                            <span class="plan-barras-popover__hint plan-barras-popover__hint--touch">Toca una pieza y después el plano para colocarla.</span>
                        </div>
                        <button
                            type="button"
                            class="plan-barras-popover__eye"
                            id="plan-equipos-toggle-visible"
                            aria-pressed="true"
                            title="Ocultar equipos POS en el plano"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="plan-barras-popover__body">
                    <div class="plan-barras-popover__list plan-barras-popover__list--equipos" id="plan-equipos-list">
                        <?php
                        $equiposCat = $equiposCatalog ?? [];
                        if ($equiposCat === []) :
                            ?>
                            <p class="plan-barras-popover__empty">No hay equipos aquí (solo los que <strong>no</strong> son repetidores). Créalos en <strong>Configuración → Equipos POS</strong> sin marcar «Repetidor».</p>
                        <?php else : ?>
                            <?php foreach ($equiposCat as $eq) : ?>
                                <?php
                                $eid = (int) ($eq['id'] ?? 0);
                                $ename = (string) ($eq['name'] ?? '');
                                $eib = trim((string) ($eq['icon_bootstrap'] ?? ''));
                                $eis = trim((string) ($eq['icon_svg'] ?? ''));
                                $eibClass = $eib === '' ? '' : (preg_match('/^bi[-\\s]/i', $eib) ? $eib : 'bi-' . preg_replace('/^bi-?/i', '', $eib));
                                $eqHue = ($eid > 0 ? ($eid * 71) : 0) % 360;
                                $eisHttp = $eis !== '' && preg_match('#^https?://#i', $eis);
                                $eisUpload = $eis !== '' && preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.svg$#i', $eis);
                                $eisSvg = $eis !== '' && str_contains($eis, '<svg');
                                ?>
                                <div
                                    role="listitem"
                                    tabindex="0"
                                    class="plan-barras-chip plan-barras-chip--equipo"
                                    draggable="false"
                                    data-equipo-id="<?= $eid ?>"
                                    data-equipo-name="<?= esc($ename, 'attr') ?>"
                                    title="<?= esc($ename, 'attr') ?> — arrastrar al plano"
                                >
                                    <span class="plan-barras-chip__preview plan-barras-chip__preview--equipo plan-barras-chip__preview--equipo-mixed" aria-hidden="true">
                                        <?php if ($eisUpload) : ?>
                                            <img src="<?= esc(upload_url($eis), 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                        <?php elseif ($eisHttp && preg_match('#\\.svg(\\?[^#]*)?(#.*)?$#i', $eis)) : ?>
                                            <img src="<?= esc($eis, 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                        <?php elseif ($eisSvg) : ?>
                                            <span class="plan-barras-chip__svg-tag">SVG</span>
                                        <?php elseif ($eibClass !== '') : ?>
                                            <i class="<?= esc($eibClass, 'attr') ?> plan-barras-chip__bi"></i>
                                        <?php else : ?>
                                            <span class="plan-barras-chip__preview-fallback" style="background:hsl(<?= $eqHue ?>,42%,38%)"></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="plan-barras-chip__label"><?= esc($ename) ?></span>
                                    <i class="bi bi-grip-vertical plan-barras-chip__grip" aria-hidden="true"></i>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div
                class="plan-barras-popover plan-equipos-popover plan-repetidores-popover"
                id="plan-repetidores-popover"
                role="region"
                aria-label="Equipos WiFi para arrastrar al plano"
                hidden
            >
                <div class="plan-barras-popover__head">
                    <div class="plan-barras-popover__head-row">
                        <div class="plan-barras-popover__head-text">
                            <span class="plan-barras-popover__title">Equipos WiFi</span>
                            <span class="plan-barras-popover__hint plan-barras-popover__hint--pointer">Arrastra al plano</span>
                            <span class="plan-barras-popover__hint plan-barras-popover__hint--touch">Toca una pieza y después el plano para colocarla.</span>
                        </div>
                        <button
                            type="button"
                            class="plan-barras-popover__eye"
                            id="plan-repetidores-toggle-visible"
                            aria-pressed="true"
                            title="Ocultar equipos WiFi en el plano"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="plan-barras-popover__body">
                    <div class="plan-barras-popover__list plan-barras-popover__list--equipos" id="plan-repetidores-list">
                        <?php
                        $repetidoresCat = $repetidoresCatalog ?? [];
                        if ($repetidoresCat === []) :
                            ?>
                            <p class="plan-barras-popover__empty">No hay equipos WiFi. Créalos en <strong>Configuración → Equipos WiFi</strong>.</p>
                        <?php else : ?>
                            <?php foreach ($repetidoresCat as $eq) : ?>
                                <?php
                                $eid = (int) ($eq['id'] ?? 0);
                                $ename = (string) ($eq['name'] ?? '');
                                $eib = trim((string) ($eq['icon_bootstrap'] ?? ''));
                                $eis = trim((string) ($eq['icon_svg'] ?? ''));
                                $eibClass = $eib === '' ? '' : (preg_match('/^bi[-\\s]/i', $eib) ? $eib : 'bi-' . preg_replace('/^bi-?/i', '', $eib));
                                $eqHue = ($eid > 0 ? ($eid * 71) : 0) % 360;
                                $eisHttp = $eis !== '' && preg_match('#^https?://#i', $eis);
                                $eisUpload = $eis !== '' && preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.svg$#i', $eis);
                                $eisSvg = $eis !== '' && str_contains($eis, '<svg');
                                ?>
                                <div
                                    role="listitem"
                                    tabindex="0"
                                    class="plan-barras-chip plan-barras-chip--equipo"
                                    draggable="false"
                                    data-equipo-id="<?= $eid ?>"
                                    data-equipo-name="<?= esc($ename, 'attr') ?>"
                                    title="<?= esc($ename, 'attr') ?> — arrastrar al plano"
                                >
                                    <span class="plan-barras-chip__preview plan-barras-chip__preview--equipo plan-barras-chip__preview--equipo-mixed" aria-hidden="true">
                                        <?php if ($eisUpload) : ?>
                                            <img src="<?= esc(upload_url($eis), 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                        <?php elseif ($eisHttp && preg_match('#\\.svg(\\?[^#]*)?(#.*)?$#i', $eis)) : ?>
                                            <img src="<?= esc($eis, 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                        <?php elseif ($eisSvg) : ?>
                                            <span class="plan-barras-chip__svg-tag">SVG</span>
                                        <?php elseif ($eibClass !== '') : ?>
                                            <i class="<?= esc($eibClass, 'attr') ?> plan-barras-chip__bi"></i>
                                        <?php else : ?>
                                            <span class="plan-barras-chip__preview-fallback" style="background:hsl(<?= $eqHue ?>,42%,38%)"></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="plan-barras-chip__label"><?= esc($ename) ?></span>
                                    <i class="bi bi-grip-vertical plan-barras-chip__grip" aria-hidden="true"></i>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (! $isDuctStudio && ! $isCableadoStudio && ! $planEditorReadOnly) : ?>
            <div
                class="plan-barras-popover plan-equipos-popover plan-cctv-popover"
                id="plan-cctv-popover"
                role="region"
                aria-label="Equipos CCTV para arrastrar al plano"
                hidden
            >
                    <div class="plan-barras-popover__head">
                        <div class="plan-barras-popover__head-row">
                            <div class="plan-barras-popover__head-text">
                                <span class="plan-barras-popover__title">Equipos CCTV</span>
                                <span class="plan-barras-popover__hint plan-barras-popover__hint--pointer">Arrastra al plano</span>
                                <span class="plan-barras-popover__hint plan-barras-popover__hint--touch">Toca una pieza y después el plano para colocarla.</span>
                            </div>
                            <button
                                type="button"
                                class="plan-barras-popover__eye"
                                id="plan-cctv-toggle-visible"
                                aria-pressed="true"
                                title="Ocultar CCTV en el plano"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="plan-barras-popover__body">
                        <div class="plan-barras-popover__list plan-barras-popover__list--equipos" id="plan-cctv-list">
                            <?php
                            $cctvCat = $equiposCctvCatalog ?? [];
                            if ($cctvCat === []) :
                                ?>
                                <p class="plan-barras-popover__empty">No hay equipos CCTV. Créalos en <strong>Configuración → Equipos CCTV</strong>.</p>
                            <?php else : ?>
                                <?php foreach ($cctvCat as $eq) : ?>
                                    <?php
                                    $eid = (int) ($eq['id'] ?? 0);
                                    $ename = (string) ($eq['name'] ?? '');
                                    $eib = trim((string) ($eq['icon_bootstrap'] ?? ''));
                                    $eis = trim((string) ($eq['icon_svg'] ?? ''));
                                    $eibClass = $eib === '' ? '' : (preg_match('/^bi[-\\s]/i', $eib) ? $eib : 'bi-' . preg_replace('/^bi-?/i', '', $eib));
                                    $eqHue = ($eid > 0 ? ($eid * 71) : 0) % 360;
                                    $eisHttp = $eis !== '' && preg_match('#^https?://#i', $eis);
                                    $eisUpload = $eis !== '' && preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.svg$#i', $eis);
                                    $eisSvg = $eis !== '' && str_contains($eis, '<svg');
                                    ?>
                                    <div role="listitem" tabindex="0" class="plan-barras-chip plan-barras-chip--equipo-instalacion"
                                        draggable="false"
                                        data-equipo-id="<?= $eid ?>"
                                        data-equipo-name="<?= esc($ename, 'attr') ?>"
                                        data-equipo-cctv="1"
                                        title="<?= esc($ename, 'attr') ?> — arrastrar al plano"
                                    >
                                        <span class="plan-barras-chip__preview plan-barras-chip__preview--equipo plan-barras-chip__preview--equipo-mixed" aria-hidden="true">
                                            <?php if ($eisUpload) : ?>
                                                <img src="<?= esc(upload_url($eis), 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                            <?php elseif ($eisHttp && preg_match('#\\.svg(\\?[^#]*)?(#.*)?$#i', $eis)) : ?>
                                                <img src="<?= esc($eis, 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                            <?php elseif ($eisSvg) : ?>
                                                <span class="plan-barras-chip__svg-tag">SVG</span>
                                            <?php elseif ($eibClass !== '') : ?>
                                                <i class="<?= esc($eibClass, 'attr') ?> plan-barras-chip__bi"></i>
                                            <?php else : ?>
                                                <span class="plan-barras-chip__preview-fallback" style="background:hsl(<?= $eqHue ?>,42%,38%)"></span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="plan-barras-chip__label"><?= esc($ename) ?></span>
                                        <i class="bi bi-grip-vertical plan-barras-chip__grip" aria-hidden="true"></i>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <?php endif; ?>

            <?php if ($isDuctStudio) : ?>
                <div
                    class="plan-barras-popover plan-equipos-popover plan-instalacion-popover"
                    id="plan-instalacion-popover"
                    role="region"
                    aria-label="Material de ductería para arrastrar al plano"
                    hidden
                >
                    <div class="plan-barras-popover__head">
                        <div class="plan-barras-popover__head-row">
                            <div class="plan-barras-popover__head-text">
                                <span class="plan-barras-popover__title">Material de ductería</span>
                            </div>
                            <button
                                type="button"
                                class="plan-barras-popover__eye"
                                id="plan-instalacion-toggle-visible"
                                aria-pressed="true"
                                title="Ocultar material de ductería en el plano"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="plan-barras-popover__body">
                        <div class="plan-barras-popover__list" id="plan-instalacion-popover-list">
                            <?php
                            $matCat = $materialDucteriaCatalog ?? [];
                            if ($matCat === []) :
                                ?>
                                <p class="plan-barras-popover__empty">No hay material de ductería. Créalo en <strong>Configuración → Material de ductería</strong>.</p>
                            <?php else : ?>
                                <?php foreach ($matCat as $mt) : ?>
                                    <?php
                                    $mid = (int) ($mt['id'] ?? 0);
                                    $mname = (string) ($mt['name'] ?? '');
                                    $mcolor = trim((string) ($mt['color'] ?? ''));
                                    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $mcolor) !== 1) {
                                        $mcolor = '#F97316';
                                    }
                                    $mcolor = strtolower($mcolor);
                                    ?>
                                    <div role="listitem" tabindex="0" class="plan-barras-chip plan-barras-chip--material-ducteria"
                                        draggable="false"
                                        data-duct-type-id="<?= $mid ?>"
                                        data-duct-type-name="<?= esc($mname, 'attr') ?>"
                                        title="<?= esc($mname, 'attr') ?> — arrastrar al plano"
                                    >
                                        <span class="plan-barras-chip__preview plan-barras-chip__preview--equipo-mixed" aria-hidden="true">
                                            <span class="plan-barras-chip__preview-fallback" style="background:<?= esc($mcolor, 'attr') ?>"></span>
                                        </span>
                                        <span class="plan-barras-chip__label"><?= esc($mname) ?></span>
                                        <i class="bi bi-grip-vertical plan-barras-chip__grip" aria-hidden="true"></i>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($scaleHint !== '') : ?>
                <div class="plan-view__scale-hint">
                    <span class="plan-view__scale-hint--pointer">Escala: <?= esc($scaleHint) ?> m/px · Rueda del ratón para zoom</span>
                    <span class="plan-view__scale-hint--touch">Escala: <?= esc($scaleHint) ?> m/px · Botones + / − o pellizco para zoom</span>
                </div>
            <?php else : ?>
                <div class="plan-view__scale-hint">
                    <span class="plan-view__scale-hint--pointer">Rueda del ratón para zoom</span>
                    <span class="plan-view__scale-hint--touch">Botones + / − o pellizco para zoom</span>
                </div>
            <?php endif; ?>

            <?php if (! $planPlanoAutosaveOnly && ! ($isCableadoStudio && $planCableadoVisorReadOnly) && ! $planEditorReadOnly) : ?>
            <div class="plan-view__footer-actions" role="group" aria-label="<?= $isCableadoStudio ? 'Guardar avance de cableado' : 'Guardar colocaciones' ?>">
                <?php if ($isCableadoStudio) : ?>
                    <button
                        type="button"
                        class="btn btn-sm btn-plan-primary"
                        id="cableado-btn-save"
                        title="Guardar colocaciones y el avance de cableado (marcado en el plano) en el servidor"
                    >
                        <i class="bi bi-floppy2" aria-hidden="true"></i>
                        Guardar
                    </button>
                <?php else : ?>
                    <button
                        type="button"
                        class="btn btn-sm btn-plan-primary"
                        id="plan-btn-save-placements"
                        title="<?= $isDuctStudio
                            ? 'Guardar en el servidor el material de ductería colocado en el plano'
                            : ($barrasMode
                            ? 'Guardar barras y zonas en el servidor'
                            : 'Guardar equipos y zonas en el servidor') ?>"
                    >
                        <i class="bi bi-floppy2" aria-hidden="true"></i>
                        Guardar
                    </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($planAdminEditor) : ?>
            <div
                class="plan-manage-backdrop"
                id="plan-manage-backdrop"
                aria-hidden="true"
            ></div>

            <aside
                class="plan-manage-panel"
                id="plan-manage-panel"
            role="dialog"
            aria-modal="true"
            aria-hidden="true"
            aria-labelledby="plan-manage-title"
        >
            <div class="plan-manage-panel__head">
                <h2 class="plan-manage-panel__title" id="plan-manage-title">Gestionar plano</h2>
                <button type="button" class="plan-manage-panel__close" id="plan-manage-close" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <div class="plan-manage-panel__body">
                <form method="post" action="<?= site_url('projects/' . $project['id'] . '/plano/dimensiones') ?>" class="plan-manage-dimensions-form" id="plan-dimensions-form">
                    <?= csrf_field() ?>
                    <div class="plan-manage-table-wrap">
                        <table class="plan-manage-table">
                            <thead>
                                <tr>
                                    <th>Altura (mts)</th>
                                    <th>Ancho (mts)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <label class="visually-hidden" for="floorplan_height_m">Altura (mts)</label>
                                        <input type="number" name="floorplan_height_m" id="floorplan_height_m" class="plan-manage-num plan-manage-num--input"
                                               step="0.01" min="0" inputmode="decimal"
                                               value="<?= esc(($project['floorplan_height_m'] ?? '') !== '' && ($project['floorplan_height_m'] ?? null) !== null ? (string) $project['floorplan_height_m'] : '', 'attr') ?>"
                                               placeholder="—">
                                    </td>
                                    <td>
                                        <label class="visually-hidden" for="floorplan_width_m">Ancho (mts)</label>
                                        <input type="number" name="floorplan_width_m" id="floorplan_width_m" class="plan-manage-num plan-manage-num--input"
                                               step="0.01" min="0" inputmode="decimal"
                                               value="<?= esc(($project['floorplan_width_m'] ?? '') !== '' && ($project['floorplan_width_m'] ?? null) !== null ? (string) $project['floorplan_width_m'] : '', 'attr') ?>"
                                               placeholder="—">
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary mt-2">Guardar</button>
                </form>

                <div class="plan-manage-upload" id="plan-upload-section">
                    <h3 class="plan-manage-upload__title">Subir imagen</h3>
                    <p class="plan-manage-upload__hint">
                        <?php if ($floorplanBasename !== '') : ?>
                            Archivo actual: <strong><?= esc($floorplanBasename) ?></strong>
                        <?php else : ?>
                            Aún no hay archivo. Elige PNG, JPG o WEBP.
                        <?php endif; ?>
                        <span class="d-block small text-muted mt-1">
                            Si falla la subida, revisa en el hosting los límites <code>upload_max_filesize</code> y <code>post_max_size</code>,
                            y que la carpeta <code>writable/uploads/floorplans</code> sea escribible.
                        </span>
                    </p>
                    <form method="post" action="<?= site_url('projects/' . $project['id'] . '/plano/upload') ?>" enctype="multipart/form-data" id="plan-upload-form">
                        <?= csrf_field() ?>
                        <input type="file" id="floorplan-file" name="floorplan" accept="image/png,image/jpeg,image/webp" class="visually-hidden" tabindex="-1">
                        <div class="plan-manage-upload__actions">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="plan-pick-file">Elegir archivo…</button>
                            <button type="submit" class="btn btn-sm btn-primary">Enviar imagen</button>
                        </div>
                    </form>
                </div>
            </div>
            </aside>
            <?php endif; ?>
            </div><!-- .plan-view__chrome -->
        </div>

        <p class="plan-view__status" id="plan-status" aria-live="polite"></p>
    </div>
</div>

<?php if (isset($ductRunsForTable)) : ?>
    <div class="card mt-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Trazos y avance</h2>
            <?php if (($auth['role'] ?? '') !== 'visor') : ?>
            <h3 class="h6">Nuevo trazo</h3>
            <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado') ?>" class="mb-4">
                <?= csrf_field() ?>
                <div class="row g-2 align-items-end flex-wrap">
                    <div class="col-auto">
                        <label for="duct-kind" class="form-label small mb-0">Tipo</label>
                        <select name="kind" id="duct-kind" class="form-select form-select-sm" required>
                            <option value="ducteria">Ductería</option>
                            <option value="cableado">Cableado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="duct-name" class="form-label small mb-0">Nombre / tramo</label>
                        <input type="text" name="name" id="duct-name" class="form-control form-control-sm" value="<?= esc(old('name', '')) ?>" required>
                    </div>
                    <div class="col-auto">
                        <label for="duct-color" class="form-label small mb-0">Color</label>
                        <input type="color" name="color_hex" id="duct-color" class="form-control form-control-color" value="#3B82F6" title="Color">
                    </div>
                    <div class="col-auto">
                        <label for="duct-progress" class="form-label small mb-0">Avance %</label>
                        <input type="number" name="progress_percent" id="duct-progress" class="form-control form-control-sm" min="0" max="100" value="0" style="width:4.5rem;">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary">Registrar</button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
            <?php if (($ductRunsForTable ?? []) === []) : ?>
                <p class="text-muted mb-0">No hay trazos aún.</p>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Nombre</th>
                            <th>Color</th>
                            <th>Avance</th>
                            <?php if (($auth['role'] ?? '') !== 'visor') : ?>
                            <th>Actualizar</th>
                            <?php endif; ?>
                            <?php if (($auth['role'] ?? '') === 'admin') : ?>
                                <th>Eliminar</th>
                            <?php endif; ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ductRunsForTable as $r) : ?>
                            <tr>
                                <td><?= esc($r['kind']) ?></td>
                                <td><?= esc($r['name']) ?></td>
                                <td><span style="display:inline-block;width:1rem;height:1rem;border-radius:2px;background:<?= esc($r['color_hex']) ?>;vertical-align:middle;"></span></td>
                                <td><?= (int) $r['progress_percent'] ?>%</td>
                                <?php if (($auth['role'] ?? '') !== 'visor') : ?>
                                <td>
                                    <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado/' . $r['id']) ?>" class="d-flex flex-wrap gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="number" name="progress_percent" min="0" max="100" value="<?= (int) $r['progress_percent'] ?>" class="form-control form-control-sm" style="width:4rem;">
                                        <input type="color" name="color_hex" value="<?= esc($r['color_hex']) ?>" class="form-control form-control-color form-control-sm" style="width:2.5rem;padding:0;">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Guardar</button>
                                    </form>
                                </td>
                                <?php endif; ?>
                                <?php if (($auth['role'] ?? '') === 'admin') : ?>
                                    <td>
                                        <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado/delete/' . $r['id']) ?>" onsubmit="return confirm('¿Eliminar este trazo?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
$__placementsSiteUrl = site_url('projects/' . $project['id'] . '/plano/placements');
$__placementsPath    = parse_url($__placementsSiteUrl, PHP_URL_PATH);
if (! is_string($__placementsPath) || $__placementsPath === '') {
    $__placementsPath = '/projects/' . $project['id'] . '/plano/placements';
}
?>
<script>
window.__PLAN = {
    assetsBase: <?= json_encode(rtrim(base_url(), '/')) ?>,
    uploadsBase: <?= json_encode(rtrim(upload_url('uploads'), '/')) ?>,
    projectId: <?= (int) $project['id'] ?>,
    projectName: <?= json_encode($project['name']) ?>,
    hasImage: <?= empty($project['floorplan_file']) ? 'false' : 'true' ?>,
    imageUrl: <?= empty($project['floorplan_file']) ? 'null' : json_encode(site_url('projects/' . $project['id'] . '/plano/imagen')) ?>,
    ductStudio: <?= $isDuctStudio ? 'true' : 'false' ?>,
    cableadoStudio: <?= $isCableadoStudio ? 'true' : 'false' ?>,
    currentUserId: <?= (int) ($auth['id'] ?? 0) ?>,
    currentUserName: <?= json_encode((string) ($auth['name'] ?? ''), JSON_UNESCAPED_UNICODE) ?>,
    currentUserUsername: <?= json_encode((string) ($auth['username'] ?? ''), JSON_UNESCAPED_UNICODE) ?>,
    inventoryMode: <?= $inventoryMode ? 'true' : 'false' ?>,
    barrasMode: <?= $barrasMode ? 'true' : 'false' ?>,
    planEditorReadOnly: <?= $planEditorReadOnly ? 'true' : 'false' ?>,
    planCanEditCatalog: <?= $planAdminEditor ? 'true' : 'false' ?>,
    isPlanAdmin: <?= $isPlanAdmin ? 'true' : 'false' ?>,
    authRole: <?= json_encode($authRoleKey, JSON_UNESCAPED_UNICODE) ?>,
    planSmartphoneViewerEnabled: <?= $planSmartphoneViewerEnabled ? 'true' : 'false' ?>,
    planInstaladorRequestMode: <?= $planInstaladorRequestMode ? 'true' : 'false' ?>,
    placementChangeRequestUrl: <?= $planInstaladorRequestMode ? json_encode(site_url('projects/' . $project['id'] . '/plano/solicitudes-cambio')) : 'null' ?>,
    planCableadoVisorReadOnly: <?= ($isCableadoStudio && $planCableadoVisorReadOnly) ? 'true' : 'false' ?>,
    cableadoSaveUrl: <?= ($isCableadoStudio && $planCableadoVisorReadOnly) ? 'null' : json_encode(site_url('projects/' . $project['id'] . '/cableado/progreso')) ?>,
    placementsUrl: <?= json_encode($__placementsSiteUrl) ?>,
    placementsPath: <?= json_encode($__placementsPath) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>,
    csrfHeader: <?= json_encode(csrf_header()) ?>,
    barrasCatalog: <?= json_encode($barrasCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    equiposCatalog: <?= json_encode($equiposCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    repetidoresCatalog: <?= json_encode($repetidoresCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    equiposInstalacionCatalog: <?= json_encode($equiposInstalacionCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    equiposCctvCatalog: <?= json_encode($equiposCctvCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    materialDucteriaCatalog: <?= json_encode($materialDucteriaCatalog ?? [], JSON_UNESCAPED_UNICODE) ?>,
    initialPlacements: <?= json_encode($placements ?? [], JSON_UNESCAPED_UNICODE) ?>,
};
</script>
<?php
$__planManageJsPath = FCPATH . 'assets/js/plan-manage.js';
$__planManageJsVer  = is_file($__planManageJsPath) ? (string) filemtime($__planManageJsPath) : (string) time();
$__planPaletteJsPath = FCPATH . 'assets/js/plan-palette.js';
$__planPaletteJsVer  = is_file($__planPaletteJsPath) ? (string) filemtime($__planPaletteJsPath) : (string) time();
$__planJsPath = FCPATH . 'assets/js/plan.js';
$__planJsVer  = is_file($__planJsPath) ? (string) filemtime($__planJsPath) : (string) time();
?>
<?php if ($planAdminEditor) : ?>
<script src="<?= base_url('assets/js/plan-manage.js?v=' . $__planManageJsVer) ?>"></script>
<?php endif; ?>
<script src="<?= base_url('assets/js/plan-palette.js?v=' . $__planPaletteJsVer) ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/fabric@5.3.0/dist/fabric.min.js"></script>
<script src="<?= base_url('assets/js/plan.js?v=' . $__planJsVer) ?>"></script>
<?= $this->endSection() ?>

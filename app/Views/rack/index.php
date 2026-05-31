<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('styles') ?>
<?php
$__planCssPath = FCPATH . 'assets/css/plan-view.css';
$__planCssVer  = is_file($__planCssPath) ? (string) filemtime($__planCssPath) : (string) time();
$__rackCssPath = FCPATH . 'assets/css/rack-view.css';
$__rackCssVer  = is_file($__rackCssPath) ? (string) filemtime($__rackCssPath) : (string) time();
?>
<link rel="stylesheet" href="<?= base_url('assets/css/plan-view.css?v=' . $__planCssVer) ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/rack-view.css?v=' . $__rackCssVer) ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$planBarBrand = (string) ($planBarBrand ?? $project['name'] ?? '');
$planBarCity  = (string) ($planBarCity ?? '');
$planBarTitle = trim($planBarBrand . ($planBarCity !== '' ? ' · ' . $planBarCity : '') . ' — Rack');
$rackType     = is_array($rackType ?? null) ? $rackType : null;

$iconRaw = $rackType !== null ? trim((string) ($rackType['icon_svg'] ?? '')) : '';
$iconHttp = $iconRaw !== '' && preg_match('#^https?://#i', $iconRaw);
$iconUpload = $iconRaw !== '' && preg_match('#^uploads/rack-type-icons/[a-zA-Z0-9._-]+\.svg$#i', $iconRaw);
$iconInline = $iconRaw !== '' && str_contains($iconRaw, '<svg');
$rackSvgSrc = $iconUpload ? upload_url($iconRaw) : ($iconHttp ? $iconRaw : '');
$rackTypeName = $rackType !== null ? trim((string) ($rackType['name'] ?? '')) : '';
$rackUnits       = $rackType !== null ? (int) ($rackType['unit_count'] ?? 0) : 0;
$rackItemsForSvg = is_array($rackItemsForSvg ?? null) ? $rackItemsForSvg : [];
$hasGeneratedRack = $rackType !== null && $rackUnits > 0;
$hasRackVisual    = $hasGeneratedRack || $rackSvgSrc !== '' || $iconInline;
$showEmptyNoType  = $rackType === null;
$showEmptyNoSvg   = $rackType !== null && ! $hasRackVisual;

$equiposInstalacion = is_array($equiposInstalacion ?? null) ? $equiposInstalacion : [];
$rackAddUrl         = site_url('projects/' . (int) $project['id'] . '/rack');
$rackReadOnly       = ! empty($rackReadOnly);
?>
<div class="plan-app rack-plan-module<?= $rackReadOnly ? ' rack-plan-module--readonly' : '' ?>" id="rack-plan-root">
    <div
        class="plan-view plan-view--rack<?= $rackReadOnly ? ' rack-plan--readonly' : '' ?>"
        id="rack-plan-view"
        data-rack-units="<?= (int) $rackUnits ?>"
        data-rack-readonly="<?= $rackReadOnly ? '1' : '0' ?>"
        data-rack-item-base="<?= esc(site_url('projects/' . (int) $project['id'] . '/rack/item'), 'attr') ?>"
    >
        <div class="plan-view__stage rack-plan-stage">
            <div class="plan-floating-cluster" role="group" aria-label="Proyecto y rack">
                <div class="plan-floating-bar">
                    <div class="plan-floating-bar__project" title="<?= esc($planBarTitle) ?>">
                        <i class="bi bi-hdd-rack plan-floating-bar__ico" aria-hidden="true"></i>
                        <div class="plan-floating-bar__text-stack">
                            <span class="plan-floating-bar__brand"><?= esc($planBarBrand) ?></span>
                            <?php if ($planBarCity !== '') : ?>
                                <span class="plan-floating-bar__city"><?= esc($planBarCity) ?></span>
                            <?php endif; ?>
                        </div>
                        <i class="bi bi-chevron-down plan-floating-bar__chev" aria-hidden="true"></i>
                    </div>
                    <span class="plan-floating-bar__sep" aria-hidden="true"></span>
                    <a class="plan-floating-bar__add plan-floating-bar__add--link" href="<?= site_url('projects/' . $project['id']) ?>" title="Volver al resumen del proyecto">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="rack-plan-main">
                <div class="plan-view__canvas-wrap rack-plan-svg-wrap" id="rack-plan-canvas-host">
                    <?php $__rack_fit = ! $showEmptyNoType && ! $showEmptyNoSvg; ?>
                    <div class="rack-plan-svg-scroller" id="rack-plan-scroller">
                        <div
                            class="rack-plan-zoom-wrap"
                            id="rack-plan-zoom-wrap"
                            <?= $__rack_fit ? ' data-rack-fit="1"' : '' ?>
                        >
                        <div class="rack-plan-svg-scaler<?= ($showEmptyNoType || $showEmptyNoSvg) ? ' rack-plan-svg-scaler--empty' : '' ?>" id="rack-plan-scaler">
                            <?php if ($showEmptyNoType) : ?>
                                <div class="rack-plan-svg-frame rack-plan-svg-frame--empty" role="status">
                                    <div class="rack-plan-empty-inner">
                                        <strong>Sin tipo de rack en el proyecto</strong>
                                        <p class="mb-0">En el resumen del proyecto elige un <strong>Rack</strong> del catálogo (Tipos de rack) con altura en U para dibujar el vano 19&quot; aquí.</p>
                                        <a class="btn btn-sm btn-primary mt-2" href="<?= site_url('projects/' . $project['id']) ?>">Ir al resumen</a>
                                    </div>
                                </div>
                            <?php elseif ($showEmptyNoSvg) : ?>
                                <div class="rack-plan-svg-frame rack-plan-svg-frame--empty" role="status">
                                    <div class="rack-plan-empty-inner">
                                        <strong><?= esc($rackTypeName !== '' ? $rackTypeName : 'Tipo de rack') ?></strong>
                                        <?php if ($rackUnits > 0) : ?>
                                            <p class="text-muted small mb-2"><?= (int) $rackUnits ?> U</p>
                                        <?php endif; ?>
                                        <p class="mb-0">Indica la <strong>altura en U</strong> del tipo en <strong>Configuración → Tipos de rack</strong> (se dibuja el rack 19&quot; a escala), o sube un <strong>icono SVG</strong> como respaldo si no usas unidades.</p>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="rack-plan-svg-frame" aria-label="<?= esc('Rack: ' . ($rackTypeName !== '' ? $rackTypeName : 'seleccionado')) ?>">
                                    <?php if ($hasGeneratedRack) : ?>
                                        <div class="rack-plan-svg-inline rack-plan-svg-inline--generated" id="rack-plan-svg-inline"><?= rack_generate_front_svg($rackUnits, ['title' => $rackTypeName, 'items' => $rackItemsForSvg, 'read_only' => $rackReadOnly]) ?></div>
                                    <?php elseif ($rackSvgSrc !== '') : ?>
                                        <img
                                            class="rack-plan-svg-img"
                                            id="rack-plan-svg-img"
                                            src="<?= esc($rackSvgSrc, 'attr') ?>"
                                            alt="<?= esc($rackTypeName !== '' ? $rackTypeName : 'Rack') ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    <?php elseif ($iconInline) : ?>
                                        <div class="rack-plan-svg-inline" id="rack-plan-svg-inline"><?= $iconRaw ?></div>
                                    <?php endif; ?>
                                    <?php if (! $hasGeneratedRack && $rackUnits > 0) : ?>
                                        <p class="rack-plan-svg-meta"><?= (int) $rackUnits ?> U · <?= esc($rackTypeName) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        </div>
                    </div>
                </div>

                <div class="plan-dock plan-dock--left" aria-label="Vista y equipos">
                    <button
                        type="button"
                        class="plan-view__btn-icon"
                        id="rack-btn-catalog"
                        title="Equipos de red (catálogo flotante)"
                        aria-expanded="false"
                        aria-controls="rack-equipos-popover"
                    >
                        <i class="bi bi-diagram-3" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="plan-view__btn-icon" id="rack-btn-fullscreen" title="Pantalla completa">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <div class="plan-dock__zoom" role="group" aria-label="Zoom">
                        <button type="button" id="rack-btn-zoom-in" title="Acercar">+</button>
                        <button type="button" id="rack-btn-zoom-out" title="Alejar">−</button>
                    </div>
                </div>

                <div class="plan-view__scale-hint rack-plan-scale-hint">
                    <span class="plan-view__scale-hint--pointer">Rueda o + / − para zoom (hasta 6×). Mano: mover si está ampliado.</span>
                    <span class="plan-view__scale-hint--touch">+ / − o pellizco para zoom. Mano: arrastrar.</span>
                </div>

                <nav class="plan-dock plan-dock--center rack-plan-tool-dock" role="toolbar" aria-label="Modo de interacción">
                    <button type="button" class="plan-tool plan-tool--active" data-rack-tool="select" id="rack-tool-select" title="Seleccionar; arrastra un equipo en el rack para moverlo entre U" aria-pressed="true">
                        <i class="bi bi-cursor" aria-hidden="true"></i>
                        <span class="visually-hidden">Seleccionar</span>
                    </button>
                    <button type="button" class="plan-tool" data-rack-tool="pan" id="rack-tool-pan" title="Mover vista (arrastrar)" aria-pressed="false">
                        <i class="bi bi-hand-index" aria-hidden="true"></i>
                        <span class="visually-hidden">Mover vista</span>
                    </button>
                </nav>

                <div
                    class="plan-barras-popover rack-equipos-popover"
                    id="rack-equipos-popover"
                    role="region"
                    aria-label="Equipos de red para arrastrar al rack"
                    hidden
                >
                    <div class="plan-barras-popover__head">
                        <div class="plan-barras-popover__head-row">
                            <div class="plan-barras-popover__head-text">
                                <span class="plan-barras-popover__title">Equipos de red</span>
                            </div>
                            <button
                                type="button"
                                class="plan-barras-popover__eye"
                                id="rack-equipos-toggle-visible"
                                aria-pressed="true"
                                title="Mostrar u ocultar equipos colocados en el rack (cuando estén dibujados)"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="plan-barras-popover__body">
                        <?php if ($showEmptyNoType || $showEmptyNoSvg) : ?>
                            <p class="plan-barras-popover__empty">Define un tipo de rack con altura en U en el proyecto para usar el catálogo aquí.</p>
                        <?php elseif ($equiposInstalacion === []) : ?>
                            <p class="plan-barras-popover__empty">No hay equipos de red con <strong>SVG</strong> listo para el rack. En <strong>Configuración → Equipos de red</strong> sube un archivo .svg (o URL / SVG embebido).</p>
                        <?php else : ?>
                            <div class="plan-barras-popover__list" id="rack-equipos-popover-list">
                                <?php foreach ($equiposInstalacion as $eq) : ?>
                                    <?php
                                    $eid = (int) ($eq['id'] ?? 0);
                                    $ename = (string) ($eq['name'] ?? '');
                                    $eis = trim((string) ($eq['icon_svg'] ?? ''));
                                    $chipSvgHref = rack_equipo_icon_image_href($eis);
                                    ?>
                                    <button
                                        type="button"
                                        class="plan-barras-chip plan-barras-chip--equipo-instalacion rack-equipos-chip"
                                        draggable="true"
                                        data-equipo-id="<?= $eid ?>"
                                        data-equipo-name="<?= esc($ename, 'attr') ?>"
                                        title="<?= esc($ename, 'attr') ?> — arrastrar al rack (SVG)"
                                    >
                                        <span class="plan-barras-chip__preview plan-barras-chip__preview--equipo plan-barras-chip__preview--equipo-mixed" aria-hidden="true">
                                            <?php if ($chipSvgHref !== null) : ?>
                                                <img src="<?= esc($chipSvgHref, 'attr') ?>" alt="" width="22" height="14" loading="lazy" style="object-fit:contain;display:block">
                                            <?php else : ?>
                                                <span class="plan-barras-chip__svg-tag" title="Sin SVG">—</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="plan-barras-chip__label"><?= esc($ename) ?></span>
                                        <i class="bi bi-grip-vertical plan-barras-chip__grip" aria-hidden="true"></i>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <form id="rack-drop-add-form" method="post" action="<?= esc($rackAddUrl, 'attr') ?>" class="d-none" aria-hidden="true" tabindex="-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="equipo_id" id="rack-drop-equipo-id" value="">
                    <input type="hidden" name="device_type" value="otro">
                    <input type="hidden" name="u_position" id="rack-drop-u-position" value="">
                    <input type="hidden" name="label" id="rack-drop-label" value="">
                </form>
                <form id="rack-delete-form" method="post" action="" class="d-none" aria-hidden="true" tabindex="-1">
                    <?= csrf_field() ?>
                </form>
            </div>
        </div>

        <?php if ($hasGeneratedRack && ! $rackReadOnly) : ?>
            <div id="rack-drop-remove-zone" class="rack-drop-remove-zone" hidden role="region" aria-label="Retirar equipo del rack">
                <i class="bi bi-trash rack-drop-remove-zone__ico" aria-hidden="true"></i>
                <span class="rack-drop-remove-zone__txt">Suelta aquí para <strong>retirar</strong> el equipo del rack</span>
            </div>
        <?php endif; ?>

        <p class="plan-view__status rack-plan-status" id="rack-plan-status" aria-live="polite">
            <?php if ($rackReadOnly) : ?>
                Vista de rack (solo lectura)<?php if ($rackTypeName !== '') : ?> · <strong><?= esc($rackTypeName) ?></strong><?php endif; ?><?= $rackUnits > 0 ? ' · ' . (int) $rackUnits . ' U' : '' ?>
            <?php elseif ($rackType !== null && $rackTypeName !== '') : ?>
                Tipo de rack: <strong><?= esc($rackTypeName) ?></strong><?= $rackUnits > 0 ? ' · ' . (int) $rackUnits . ' U' : '' ?>
            <?php else : ?>
                Vista de rack del proyecto
            <?php endif; ?>
        </p>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var root = document.getElementById('rack-plan-view');
  var host = document.getElementById('rack-plan-canvas-host');
  var scroller = document.getElementById('rack-plan-scroller');
  var zoomWrap = document.getElementById('rack-plan-zoom-wrap');
  var scaler = document.getElementById('rack-plan-scaler');
  if (!root || !host || !scroller || !scaler) return;

  var rackReadOnly = root.getAttribute('data-rack-readonly') === '1';
  var fitEnabled = !!(zoomWrap && zoomWrap.getAttribute('data-rack-fit') === '1');
  /** Máximo zoom respecto a la escala que muestra todo el rack (acercamiento permitido) */
  var ZOOM_HEADROOM = 6;

  if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) {
    root.classList.add('plan-view--coarse-pointer');
  }

  var scale = 1;
  var panX = 0;
  var panY = 0;
  var baseW = 0;
  var baseH = 0;
  var toolMode = rackReadOnly ? 'pan' : 'select';
  var panDragging = false;
  var panLastX = 0;
  var panLastY = 0;

  /** viewBox como fallback cuando baseVal falla tras insertar SVG en el DOM */
  function svgIntrinsicSizeFromViewBoxAttr(svg) {
    var raw = svg && svg.getAttribute && svg.getAttribute('viewBox');
    if (!raw) return null;
    var p = raw
      .trim()
      .replace(/,/g, ' ')
      .split(/\s+/)
      .filter(function (x) {
        return x !== '';
      });
    if (p.length !== 4) return null;
    var w = parseFloat(p[2]);
    var h = parseFloat(p[3]);
    return w > 0 && h > 0 ? { w: w, h: h } : null;
  }

  function refreshBaseSize() {
    baseW = 0;
    baseH = 0;
    var img = document.getElementById('rack-plan-svg-img');
    var inline = document.getElementById('rack-plan-svg-inline');
    if (img && img.naturalWidth > 0) {
      baseW = img.naturalWidth;
      baseH = img.naturalHeight;
      return;
    }
    if (!inline) return;
    var svg = inline.querySelector('svg');
    if (!svg) return;
    try {
      var vb = svg.viewBox && svg.viewBox.baseVal;
      if (vb && vb.width > 0 && vb.height > 0) {
        baseW = vb.width;
        baseH = vb.height;
        return;
      }
    } catch (e1) {}
    var fromAttr = svgIntrinsicSizeFromViewBoxAttr(svg);
    if (fromAttr) {
      baseW = fromAttr.w;
      baseH = fromAttr.h;
      return;
    }
    try {
      var bb = svg.getBBox();
      if (bb.width > 0 && bb.height > 0) {
        baseW = bb.width;
        baseH = bb.height;
      }
    } catch (e2) {}
  }

  /**
   * El rack va dentro de un flex centrado + translate(pan). Sin tope, overflow:hidden
   * recorta todo y parece que “desapareció”. Mantener al menos `edge` px del rack visibles.
   */
  function clampRackPan() {
    if (!fitEnabled || !zoomWrap || baseW < 8 || baseH < 8) return;
    var edge = 40;
    var cw = scroller.clientWidth;
    var ch = scroller.clientHeight;
    if (cw < 24 || ch < 24) return;
    var zw = Math.max(1, Math.ceil(baseW * scale));
    var zh = Math.max(1, Math.ceil(baseH * scale));
    var minX = edge - (cw + zw) / 2;
    var maxX = (cw + zw) / 2 - edge;
    var minY = edge - (ch + zh) / 2;
    var maxY = (ch + zh) / 2 - edge;
    if (minX > maxX) panX = 0;
    else panX = Math.min(maxX, Math.max(minX, panX));
    if (minY > maxY) panY = 0;
    else panY = Math.min(maxY, Math.max(minY, panY));
  }

  function applyTransformAndLayout() {
    if (!fitEnabled || !zoomWrap) {
      scaler.style.transform = '';
      if (zoomWrap) zoomWrap.style.transform = '';
      return;
    }

    if (baseW < 8 || baseH < 8) {
      scaler.classList.remove('rack-plan-svg-scaler--fit');
      zoomWrap.classList.remove('rack-plan-zoom-wrap--fit');
      scaler.style.transformOrigin = '';
      scaler.style.width = '';
      scaler.style.height = '';
      scaler.style.transform = '';
      zoomWrap.style.width = '';
      zoomWrap.style.height = '';
      zoomWrap.style.transform = '';
      return;
    }

    var pad = 24;
    var cw = scroller.clientWidth;
    var ch = scroller.clientHeight;
    if (cw > 40 && ch > 40) {
      var ax = Math.max(8, cw - pad);
      var ay = Math.max(8, ch - pad);
      var capFit = Math.min(ax / baseW, ay / baseH) * 0.985;
      if (capFit > 0 && isFinite(capFit)) {
        var capMax = capFit * ZOOM_HEADROOM;
        scale = Math.min(Math.max(0.02, scale), capMax);
      }
    }

    scaler.classList.add('rack-plan-svg-scaler--fit');
    zoomWrap.classList.add('rack-plan-zoom-wrap--fit');
    scaler.style.transformOrigin = '0 0';
    scaler.style.transform = 'scale(' + scale + ')';
    scaler.style.width = baseW + 'px';
    scaler.style.height = baseH + 'px';
    var zw = Math.max(1, Math.ceil(baseW * scale));
    var zh = Math.max(1, Math.ceil(baseH * scale));
    clampRackPan();
    zoomWrap.style.width = zw + 'px';
    zoomWrap.style.height = zh + 'px';
    zoomWrap.style.transform = 'translate(' + panX + 'px,' + panY + 'px)';
  }

  function clampScale(s) {
    return Math.max(0.08, Math.min(24, s));
  }

  var fitAttempts = 0;
  function fitToView() {
    refreshBaseSize();

    var pad = 24;
    var cw = scroller.clientWidth;
    var ch = scroller.clientHeight;
    var availW = Math.max(0, cw - pad);
    var availH = Math.max(0, ch - pad);

    if (availW < 40 || availH < 40) {
      fitAttempts += 1;
      if (fitAttempts <= 24) {
        requestAnimationFrame(function () {
          requestAnimationFrame(fitToView);
        });
      }
      return;
    }

    fitAttempts = 0;

    if (!fitEnabled) {
      panX = 0;
      panY = 0;
      scale = 1;
      applyTransformAndLayout();
      scroller.scrollTop = 0;
      scroller.scrollLeft = 0;
      return;
    }

    if (baseW < 8 || baseH < 8) {
      scale = 1;
      panX = 0;
      panY = 0;
      applyTransformAndLayout();
      scroller.scrollTop = 0;
      scroller.scrollLeft = 0;
      return;
    }

    var fitW = availW / baseW;
    var fitH = availH / baseH;
    var fit = Math.min(fitW, fitH) * 0.985;
    scale = clampScale(fit);
    panX = 0;
    panY = 0;
    applyTransformAndLayout();
    scroller.scrollTop = 0;
    scroller.scrollLeft = 0;
  }

  var resizeTimer = null;
  function scheduleFit() {
    if (resizeTimer) {
      clearTimeout(resizeTimer);
    }
    resizeTimer = setTimeout(function () {
      resizeTimer = null;
      fitToView();
    }, 120);
  }

  if (typeof ResizeObserver !== 'undefined') {
    var ro = new ResizeObserver(scheduleFit);
    ro.observe(scroller);
  } else {
    window.addEventListener('resize', scheduleFit);
  }

  var zIn = document.getElementById('rack-btn-zoom-in');
  var zOut = document.getElementById('rack-btn-zoom-out');
  if (zIn) {
    zIn.addEventListener('click', function () {
      scale = clampScale(scale * 1.2);
      refreshBaseSize();
      applyTransformAndLayout();
    });
  }
  if (zOut) {
    zOut.addEventListener('click', function () {
      scale = clampScale(scale / 1.2);
      refreshBaseSize();
      applyTransformAndLayout();
    });
  }
  scroller.addEventListener(
    'wheel',
    function (e) {
      if (e.ctrlKey) {
        return;
      }
      e.preventDefault();
      var up = e.deltaY < 0;
      scale = clampScale(scale * (up ? 1.1 : 1 / 1.1));
      refreshBaseSize();
      applyTransformAndLayout();
    },
    { passive: false }
  );

  var pinchLast = 0;
  var panTouchId = null;

  scroller.addEventListener(
    'touchstart',
    function (e) {
      if (e.touches.length === 2) {
        panDragging = false;
        panTouchId = null;
        var t0 = e.touches[0];
        var t1 = e.touches[1];
        pinchLast = Math.hypot(t0.clientX - t1.clientX, t0.clientY - t1.clientY);
      } else if (fitEnabled && toolMode === 'pan' && e.touches.length === 1) {
        var t = e.touches[0];
        panTouchId = t.identifier;
        panLastX = t.clientX;
        panLastY = t.clientY;
        panDragging = true;
      }
    },
    { passive: true }
  );
  scroller.addEventListener(
    'touchmove',
    function (e) {
      if (e.touches.length === 2 && pinchLast > 0) {
        panDragging = false;
        panTouchId = null;
        var t0 = e.touches[0];
        var t1 = e.touches[1];
        var d = Math.hypot(t0.clientX - t1.clientX, t0.clientY - t1.clientY);
        e.preventDefault();
        scale = clampScale((scale * d) / pinchLast);
        pinchLast = d;
        refreshBaseSize();
        applyTransformAndLayout();
        return;
      }
      if (e.touches.length === 1 && panDragging && toolMode === 'pan' && panTouchId != null && fitEnabled) {
        var t2 = e.touches[0];
        if (t2.identifier === panTouchId) {
          e.preventDefault();
          panX += t2.clientX - panLastX;
          panY += t2.clientY - panLastY;
          panLastX = t2.clientX;
          panLastY = t2.clientY;
          applyTransformAndLayout();
        }
      }
    },
    { passive: false }
  );
  scroller.addEventListener('touchend', function (e) {
    if (e.touches.length < 2) {
      pinchLast = 0;
    }
    if (e.touches.length === 0 || (panTouchId != null && !Array.from(e.touches).some(function (t) { return t.identifier === panTouchId; }))) {
      panDragging = false;
      panTouchId = null;
      scroller.classList.remove('rack-plan-scroller--grabbing');
    }
  });

  function setRackToolMode(mode) {
    panDragging = false;
    panTouchId = null;
    scroller.classList.remove('rack-plan-scroller--grabbing');
    toolMode = mode === 'pan' ? 'pan' : 'select';
    if (root) {
      root.classList.toggle('rack-plan--mode-pan', toolMode === 'pan');
    }
    var selBtn = document.getElementById('rack-tool-select');
    var panBtn = document.getElementById('rack-tool-pan');
    if (selBtn) {
      selBtn.classList.toggle('plan-tool--active', toolMode === 'select');
      selBtn.setAttribute('aria-pressed', toolMode === 'select' ? 'true' : 'false');
    }
    if (panBtn) {
      panBtn.classList.toggle('plan-tool--active', toolMode === 'pan');
      panBtn.setAttribute('aria-pressed', toolMode === 'pan' ? 'true' : 'false');
    }
  }

  if (!rackReadOnly) {
    document.querySelectorAll('[data-rack-tool]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var m = btn.getAttribute('data-rack-tool');
        setRackToolMode(m || 'select');
      });
    });
  } else {
    setRackToolMode('pan');
  }

  scroller.addEventListener('mousedown', function (e) {
    if (!fitEnabled || toolMode !== 'pan' || e.button !== 0) return;
    panDragging = true;
    panLastX = e.clientX;
    panLastY = e.clientY;
    scroller.classList.add('rack-plan-scroller--grabbing');
    e.preventDefault();
  });
  document.addEventListener('mousemove', function (e) {
    if (!panDragging || toolMode !== 'pan') return;
    panX += e.clientX - panLastX;
    panY += e.clientY - panLastY;
    panLastX = e.clientX;
    panLastY = e.clientY;
    applyTransformAndLayout();
  });
  document.addEventListener('mouseup', function () {
    if (!panDragging) return;
    panDragging = false;
    scroller.classList.remove('rack-plan-scroller--grabbing');
  });

  if (!rackReadOnly) {
  var rackEquipPopover = document.getElementById('rack-equipos-popover');
  var rackCatalogBtn = document.getElementById('rack-btn-catalog');
  var rackEquipList = document.getElementById('rack-equipos-popover-list');
  var rackDropForm = document.getElementById('rack-drop-add-form');
  var rackDropEquipoId = document.getElementById('rack-drop-equipo-id');
  var rackDropU = document.getElementById('rack-drop-u-position');
  var rackDropLabel = document.getElementById('rack-drop-label');
  var rackEyeBtn = document.getElementById('rack-equipos-toggle-visible');
  var rackMaxU = parseInt(String(root.getAttribute('data-rack-units') || '0'), 10);
  var rackSvgInline = document.getElementById('rack-plan-svg-inline');
  var rackRemoveZone = document.getElementById('rack-drop-remove-zone');
  var rackItemMoveBase = String(root.getAttribute('data-rack-item-base') || '').replace(/\/+$/, '');
  var rackDelForm = document.getElementById('rack-delete-form');
  var rackSuppressMountedClickUntil = 0;

  function rackPostItemPosition(itemId, newU) {
    if (itemId < 1 || !rackItemMoveBase || newU < 1) {
      return Promise.resolve();
    }
    var moveUrl = rackItemMoveBase + '/' + itemId + '/position';
    var fdMv = new FormData();
    fdMv.append('u_position', String(newU));
    rackAppendCsrf(fdMv);
    return fetch(moveUrl, {
      method: 'POST',
      body: fdMv,
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
    })
      .then(function (res) {
        return res.json().catch(function () {
          return { ok: false, error: 'Respuesta no válida del servidor.' };
        });
      })
      .then(function (data) {
        if (!rackApplySvgResponse(data)) {
          window.alert((data && data.error) || 'No se pudo mover el equipo.');
        }
        return data;
      })
      .catch(function () {
        window.alert('Error de red al mover el equipo.');
      });
  }

  function clearRackMountedSelection() {
    if (rackSvgInline) {
      rackSvgInline.querySelectorAll('.rack-mounted-item--selected').forEach(function (el) {
        el.classList.remove('rack-mounted-item--selected');
      });
    }
  }

  function selectRackMountedItem(item) {
    if (!item || !rackSvgInline) return;
    clearRackMountedSelection();
    item.classList.add('rack-mounted-item--selected');
  }

  function rackAppendCsrf(fd) {
    var f = document.getElementById('rack-drop-add-form');
    if (!f) return;
    var h = f.querySelector('input[type="hidden"][name^="csrf"]');
    if (h && h.name) fd.append(h.name, h.value);
  }

  function rackApplySvgResponse(data) {
    if (!data || !data.ok || typeof data.svgHtml !== 'string') return false;
    if (!rackSvgInline) return false;
    clearRackMountedSelection();
    rackSvgInline.innerHTML = data.svgHtml;
    requestAnimationFrame(function () {
      requestAnimationFrame(fitToView);
    });
    return true;
  }

  function rackDeleteMountedByUrl(url) {
    if (!url || !rackDelForm) return;
    if (!window.confirm('¿Quitar este equipo del rack?')) return;
    rackDelForm.setAttribute('action', url);
    var dfd = new FormData(rackDelForm);
    fetch(String(url), {
      method: 'POST',
      body: dfd,
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
    })
      .then(function (res) {
        return res.json().catch(function () {
          return { ok: false, error: 'Respuesta no válida del servidor.' };
        });
      })
      .then(function (data) {
        if (!rackApplySvgResponse(data)) {
          window.alert((data && data.error) || 'No se pudo quitar el equipo.');
        }
      })
      .catch(function () {
        window.alert('Error de red al quitar el equipo.');
      });
  }

  function rackShowRemoveZone(show) {
    if (!rackRemoveZone) return;
    rackRemoveZone.hidden = !show;
    if (!show) rackRemoveZone.classList.remove('rack-drop-remove-zone--hover');
  }

  function isRackEquipPopoverOpen() {
    return rackEquipPopover && !rackEquipPopover.hidden;
  }

  function setRackEquipPopoverOpen(open) {
    if (!rackEquipPopover || !rackCatalogBtn) return;
    rackEquipPopover.hidden = !open;
    rackCatalogBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    rackCatalogBtn.classList.toggle('is-active', !!open);
  }

  rackCatalogBtn?.addEventListener('click', function (ev) {
    ev.stopPropagation();
    setRackEquipPopoverOpen(!isRackEquipPopoverOpen());
  });

  document.addEventListener(
    'click',
    function (ev) {
      if (!isRackEquipPopoverOpen()) return;
      var t = ev.target;
      if (rackEquipPopover.contains(t) || rackCatalogBtn.contains(t)) return;
      setRackEquipPopoverOpen(false);
    },
    true
  );

  function isRackEquipoDrag(dt) {
    if (!dt || !dt.types) return false;
    return Array.from(dt.types).indexOf('application/x-rack-equipo') !== -1;
  }

  function isRackScrollerDropDrag(dt) {
    return isRackEquipoDrag(dt);
  }

  function findRackUSlotFromPoint(cx, cy) {
    var stack = document.elementsFromPoint(cx, cy);
    if (!stack || !stack.length) return null;
    for (var i = 0; i < stack.length; i++) {
      var el = stack[i];
      if (!el || !el.closest) continue;
      var slot = el.closest('.rack-u-slot');
      if (slot) return slot;
    }
    return null;
  }

  var dropHintSlot = null;
  function setDropHintSlot(slot) {
    if (dropHintSlot === slot) return;
    if (dropHintSlot) dropHintSlot.classList.remove('rack-u-slot--drop-hint');
    dropHintSlot = slot;
    if (dropHintSlot) dropHintSlot.classList.add('rack-u-slot--drop-hint');
  }

  rackEquipList?.addEventListener('dragstart', function (e) {
    var chip = e.target && e.target.closest ? e.target.closest('.rack-equipos-chip') : null;
    if (!chip) return;
    var id = parseInt(String(chip.getAttribute('data-equipo-id') || '0'), 10);
    var name = String(chip.getAttribute('data-equipo-name') || '');
    try {
      e.dataTransfer.setData('application/x-rack-equipo', '1');
    } catch (e0) {}
    e.dataTransfer.setData('text/plain', JSON.stringify({ k: 'rackEquipo', id: id, name: name }));
    e.dataTransfer.effectAllowed = 'copy';
  });

  rackEquipList?.addEventListener('dragend', function () {
    setDropHintSlot(null);
    rackShowRemoveZone(false);
  });

  var rackMovePtr = null;
  var rackResizePtr = null;

  if (rackSvgInline) {
    rackSvgInline.addEventListener('pointerdown', function (e) {
      if (toolMode === 'pan') return;
      var h = e.target && e.target.closest ? e.target.closest('.rack-mounted-item__resize') : null;
      if (h && rackSvgInline.contains(h)) {
        var itemR = h.closest ? h.closest('.rack-mounted-item') : null;
        if (!itemR) return;
        var url = itemR.getAttribute('data-resize-url');
        if (!url) return;
        e.preventDefault();
        e.stopPropagation();
        var topU = parseInt(String(itemR.getAttribute('data-u') || '0'), 10);
        var curH = parseInt(String(itemR.getAttribute('data-u-height') || '1'), 10);
        if (topU < 1) return;
        rackResizePtr = {
          pointerId: e.pointerId,
          url: url,
          topU: topU,
          startH: curH,
          lastH: curH,
          handle: h,
        };
        try {
          h.setPointerCapture(e.pointerId);
        } catch (eCap) {}
        document.body.style.cursor = 'ns-resize';
        return;
      }
      if (e.target && e.target.closest && e.target.closest('.rack-mounted-item__delete')) return;
      var item = e.target && e.target.closest ? e.target.closest('.rack-mounted-item') : null;
      if (!item || !rackSvgInline.contains(item)) return;
      var rid = parseInt(String(item.getAttribute('data-rack-item-id') || '0'), 10);
      if (rid < 1) return;
      if (rackResizePtr || rackMovePtr) return;
      rackMovePtr = {
        pointerId: e.pointerId,
        itemHost: item,
        rid: rid,
        fromU: parseInt(String(item.getAttribute('data-u') || '0'), 10),
        deleteUrl: String(item.getAttribute('data-delete-url') || ''),
        startX: e.clientX,
        startY: e.clientY,
        armed: false,
      };
      try {
        item.setPointerCapture(e.pointerId);
      } catch (eCap2) {}
    });

    rackSvgInline.addEventListener('pointermove', function (e) {
      if (rackResizePtr && e.pointerId === rackResizePtr.pointerId) {
        var slot = findRackUSlotFromPoint(e.clientX, e.clientY);
        if (!slot) return;
        var slotU = parseInt(String(slot.getAttribute('data-u') || '0'), 10);
        if (slotU < 1) return;
        var topU = rackResizePtr.topU;
        var bottomU = Math.min(topU, Math.max(1, slotU));
        var nh = topU - bottomU + 1;
        if (nh < 1) nh = 1;
        if (nh > topU) nh = topU;
        rackResizePtr.lastH = nh;
        return;
      }
      if (!rackMovePtr || e.pointerId !== rackMovePtr.pointerId) return;
      var dx = e.clientX - rackMovePtr.startX;
      var dy = e.clientY - rackMovePtr.startY;
      if (!rackMovePtr.armed) {
        if (dx * dx + dy * dy < 64) return;
        rackMovePtr.armed = true;
        rackShowRemoveZone(true);
        document.body.style.cursor = 'grabbing';
      }
      var slotM = findRackUSlotFromPoint(e.clientX, e.clientY);
      var uOk = false;
      if (slotM) {
        var uHint = parseInt(String(slotM.getAttribute('data-u') || '0'), 10);
        uOk = uHint > 0 && (rackMaxU < 1 || uHint <= rackMaxU);
      }
      setDropHintSlot(uOk ? slotM : null);
      if (rackRemoveZone && !rackRemoveZone.hidden) {
        var stack = document.elementsFromPoint(e.clientX, e.clientY);
        var overRz = false;
        for (var ri = 0; ri < stack.length; ri++) {
          var elz = stack[ri];
          if (elz === rackRemoveZone || (rackRemoveZone.contains && rackRemoveZone.contains(elz))) {
            overRz = true;
            break;
          }
        }
        rackRemoveZone.classList.toggle('rack-drop-remove-zone--hover', overRz);
      }
    });

    rackSvgInline.addEventListener('pointerup', function (e) {
      if (rackResizePtr && e.pointerId === rackResizePtr.pointerId) {
        var p = rackResizePtr;
        rackResizePtr = null;
        document.body.style.cursor = '';
        try {
          if (p.handle && p.handle.releasePointerCapture) {
            p.handle.releasePointerCapture(e.pointerId);
          }
        } catch (eRel) {}
        if (!rackDelForm || p.lastH === p.startH) return;
        var fdR = new FormData();
        fdR.append('u_height', String(p.lastH));
        rackAppendCsrf(fdR);
        fetch(p.url, {
          method: 'POST',
          body: fdR,
          credentials: 'same-origin',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
          },
        })
          .then(function (res) {
            return res.json().catch(function () {
              return { ok: false, error: 'Respuesta no válida del servidor.' };
            });
          })
          .then(function (data) {
            if (!rackApplySvgResponse(data)) {
              window.alert((data && data.error) || 'No se pudo actualizar la altura en U.');
            }
          })
          .catch(function () {
            window.alert('Error de red al actualizar la altura.');
          });
        return;
      }
      if (!rackMovePtr || e.pointerId !== rackMovePtr.pointerId) return;
      var pm = rackMovePtr;
      rackMovePtr = null;
      document.body.style.cursor = '';
      try {
        if (pm.itemHost && pm.itemHost.releasePointerCapture) {
          pm.itemHost.releasePointerCapture(e.pointerId);
        }
      } catch (eRelM) {}
      setDropHintSlot(null);
      if (rackRemoveZone) {
        rackRemoveZone.classList.remove('rack-drop-remove-zone--hover');
      }
      if (pm.armed) {
        rackSuppressMountedClickUntil = Date.now() + 450;
        var stack2 = document.elementsFromPoint(e.clientX, e.clientY);
        var overRemove = false;
        if (rackRemoveZone && !rackRemoveZone.hidden) {
          for (var j = 0; j < stack2.length; j++) {
            var elr = stack2[j];
            if (elr === rackRemoveZone || (rackRemoveZone.contains && rackRemoveZone.contains(elr))) {
              overRemove = true;
              break;
            }
          }
        }
        rackShowRemoveZone(false);
        if (overRemove && pm.deleteUrl) {
          if (window.confirm('¿Quitar este equipo del rack?')) {
            rackDeleteMountedByUrl(pm.deleteUrl);
          }
        } else {
          var slotD = findRackUSlotFromPoint(e.clientX, e.clientY);
          var newU = 0;
          if (slotD) {
            newU = parseInt(String(slotD.getAttribute('data-u') || '0'), 10);
          }
          if (newU > 0 && newU !== pm.fromU && (rackMaxU < 1 || newU <= rackMaxU)) {
            rackPostItemPosition(pm.rid, newU);
          }
        }
      }
    });

    rackSvgInline.addEventListener('pointercancel', function (e) {
      if (rackResizePtr && e.pointerId === rackResizePtr.pointerId) {
        var p2 = rackResizePtr;
        rackResizePtr = null;
        document.body.style.cursor = '';
        try {
          if (p2.handle && p2.handle.releasePointerCapture) {
            p2.handle.releasePointerCapture(e.pointerId);
          }
        } catch (eRel2) {}
        return;
      }
      if (!rackMovePtr || e.pointerId !== rackMovePtr.pointerId) return;
      var pm2 = rackMovePtr;
      rackMovePtr = null;
      document.body.style.cursor = '';
      try {
        if (pm2.itemHost && pm2.itemHost.releasePointerCapture) {
          pm2.itemHost.releasePointerCapture(e.pointerId);
        }
      } catch (eRel3) {}
      setDropHintSlot(null);
      if (rackRemoveZone) {
        rackRemoveZone.classList.remove('rack-drop-remove-zone--hover');
      }
      rackShowRemoveZone(false);
    });
  }

  scroller.addEventListener('dragover', function (e) {
    if (!isRackScrollerDropDrag(e.dataTransfer)) return;
    e.preventDefault();
    try {
      e.dataTransfer.dropEffect = 'copy';
    } catch (e0) {}
    var slot = findRackUSlotFromPoint(e.clientX, e.clientY);
    var uOk = false;
    if (slot) {
      var uHint = parseInt(String(slot.getAttribute('data-u') || '0'), 10);
      uOk = uHint > 0 && (rackMaxU < 1 || uHint <= rackMaxU);
    }
    setDropHintSlot(uOk ? slot : null);
  });

  scroller.addEventListener('dragleave', function (e) {
    if (!isRackScrollerDropDrag(e.dataTransfer)) return;
    if (!scroller.contains(e.relatedTarget)) {
      setDropHintSlot(null);
    }
  });

  scroller.addEventListener('drop', function (e) {
    e.preventDefault();
    setDropHintSlot(null);
    var raw = e.dataTransfer.getData('text/plain');
    var payload = null;
    try {
      payload = JSON.parse(raw);
    } catch (e1) {
      return;
    }
    if (!payload) return;

    var slot = findRackUSlotFromPoint(e.clientX, e.clientY);
    var uStr = '';
    if (slot) {
      var u0 = parseInt(String(slot.getAttribute('data-u') || '0'), 10);
      if (u0 > 0 && (rackMaxU < 1 || u0 <= rackMaxU)) {
        uStr = String(u0);
      }
    }

    if (payload.k === 'rackEquipo') {
      if (payload.id < 1 || !rackDropForm || !rackDropEquipoId) return;
      if (rackMaxU > 0 && uStr === '') {
        window.alert('Suelta el equipo sobre una casilla U del rack (zona numerada de cada hueco).');
        return;
      }
      rackDropEquipoId.value = String(payload.id);
      if (rackDropU) rackDropU.value = uStr;
      if (rackDropLabel) rackDropLabel.value = String(payload.name || '');
      var fd = new FormData(rackDropForm);
      fetch(rackDropForm.action, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
      })
        .then(function (res) {
          return res.json().catch(function () {
            return { ok: false, error: 'Respuesta no válida del servidor.' };
          });
        })
        .then(function (data) {
          if (!rackApplySvgResponse(data)) {
            window.alert((data && data.error) || 'No se pudo guardar el equipo en el rack.');
          }
        })
        .catch(function () {
          window.alert('Error de red al guardar en el rack.');
        });
      return;
    }

  });

  rackEyeBtn?.addEventListener('click', function () {
    var pressed = rackEyeBtn.getAttribute('aria-pressed') !== 'false';
    var next = !pressed;
    rackEyeBtn.setAttribute('aria-pressed', next ? 'true' : 'false');
    var ico = rackEyeBtn.querySelector('i');
    if (ico) {
      ico.className = next ? 'bi bi-eye' : 'bi bi-eye-slash';
    }
    root.classList.toggle('rack-plan--equip-visual-hidden', !next);
  });

  if (rackSvgInline) {
    rackSvgInline.addEventListener('click', function (e) {
      if (Date.now() < rackSuppressMountedClickUntil) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
      if (e.target && e.target.closest && e.target.closest('.rack-mounted-item__resize')) {
        return;
      }
      var delHit = e.target && e.target.closest ? e.target.closest('.rack-mounted-item__delete') : null;
      if (delHit) {
        e.preventDefault();
        e.stopPropagation();
        var host = delHit.closest ? delHit.closest('.rack-mounted-item') : null;
        var url = host && host.getAttribute ? host.getAttribute('data-delete-url') : null;
        if (url) {
          rackDeleteMountedByUrl(url);
        }
        return;
      }
      var item = e.target && e.target.closest ? e.target.closest('.rack-mounted-item') : null;
      if (item) {
        e.preventDefault();
        selectRackMountedItem(item);
        return;
      }
      clearRackMountedSelection();
    });
  }
  }

  var imgEl = document.getElementById('rack-plan-svg-img');
  if (imgEl) {
    if (imgEl.complete && imgEl.naturalWidth > 0) {
      requestAnimationFrame(function () {
        requestAnimationFrame(fitToView);
      });
    } else {
      imgEl.addEventListener('load', function () {
        requestAnimationFrame(function () {
          requestAnimationFrame(fitToView);
        });
      });
    }
  } else if (document.getElementById('rack-plan-svg-inline')) {
    requestAnimationFrame(function () {
      requestAnimationFrame(fitToView);
    });
  } else {
    applyTransformAndLayout();
  }

  window.addEventListener('load', scheduleFit);

  var btnFs = document.getElementById('rack-btn-fullscreen');
  if (btnFs) {
    btnFs.addEventListener('click', function () {
      if (!document.fullscreenElement) {
        root.classList.add('plan-view--fullscreen');
        var p = root.requestFullscreen && root.requestFullscreen();
        if (p && typeof p.catch === 'function') {
          p.catch(function () {});
        }
      } else if (document.exitFullscreen) {
        document.exitFullscreen();
      }
    });
  }
  document.addEventListener('fullscreenchange', function () {
    if (!document.fullscreenElement && root) {
      root.classList.remove('plan-view--fullscreen');
    }
    requestAnimationFrame(function () {
      requestAnimationFrame(fitToView);
    });
  });
})();
</script>
<?= $this->endSection() ?>

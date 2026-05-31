(function () {
  const cfg = window.__PLAN;
  if (!cfg) return;
  if (window.__OBRA_PLAN_JS_ACTIVE) {
    return;
  }
  window.__OBRA_PLAN_JS_ACTIVE = true;
  const ductStudio = !!(cfg && cfg.ductStudio);
  const cableadoStudio = !!(cfg && cfg.cableadoStudio);
  /** Visor en módulo Avance: solo toggles de capas; sin marcar cableado al tocar equipos/barras. */
  const planCableadoVisorReadOnly = !!(cfg && cfg.planCableadoVisorReadOnly);
  const inventoryMode = !!(cfg && cfg.inventoryMode);
  const barrasMode = !!(cfg && cfg.barrasMode);
  const planEditorReadOnly = !!(cfg && cfg.planEditorReadOnly);
  const planSmartphoneViewerEnabled = !!(cfg && cfg.planSmartphoneViewerEnabled);
  const planInstaladorRequestMode = !!(cfg && cfg.planInstaladorRequestMode);
  let planSmartphoneActive = false;
  const PLAN_SMARTPHONE_MAX_WIDTH = 767.98;
  const PLAN_TABLET_MAX_WIDTH = 1024;

  function isPlanReadOnlyMode() {
    return planEditorReadOnly || planSmartphoneActive;
  }

  function canUseInstaladorPlacementRequest() {
    return planInstaladorRequestMode && !planSmartphoneActive;
  }
  const placementChangeRequestUrl = String((cfg && cfg.placementChangeRequestUrl) || "").trim();
  const instaladorRequestOrigins = Object.create(null);
  let instaladorPendingPlacementId = null;

  /**
   * Barras sin selección ni edición en canvas: plano general, inventario (solo equipos),
   * o vista sin módulo Barras / ductería / cableado.
   */
  function barraEsSoloVistaEnPlano() {
    if (inventoryMode && !barrasMode) {
      return true;
    }
    return !barrasMode && !inventoryMode && !ductStudio && !cableadoStudio;
  }

  /** Ductería (fuera del módulo Barras): solo cantidad de nodos en inspector; inventario no selecciona barras. */
  function isBarraInspectorNodosSolamente() {
    return ductStudio && !barrasMode;
  }

  const canvasEl = document.getElementById("plan-canvas");
  const statusEl = document.getElementById("plan-status");
  const stageEl = document.querySelector(".plan-view__stage");
  const rootEl = document.querySelector(".plan-view");
  const emptyEl = document.getElementById("plan-empty");
  const inspectorEl = document.getElementById("plan-inspector");
  const inspLabel = document.getElementById("plan-insp-label");
  const inspC1 = document.getElementById("plan-insp-c1");
  const inspC2 = document.getElementById("plan-insp-c2");
  const inspTitle = document.getElementById("plan-insp-title");
  const inspLabelCaption = document.getElementById("plan-insp-label-caption");
  const inspRowCounters = document.getElementById("plan-insp-row-counters");
  const inspRowAngle = document.getElementById("plan-insp-row-angle");
  const inspAngle = document.getElementById("plan-insp-angle");
  const inspFoot = document.getElementById("plan-insp-foot");
  const footMarkerHtml = inspFoot ? inspFoot.innerHTML : "";
  const inspRowInventory = document.getElementById("plan-insp-row-inventory");
  const inspAlias = document.getElementById("plan-insp-alias");
  const inspSerial = document.getElementById("plan-insp-serial");
  const inspRowBarra = document.getElementById("plan-insp-row-barra");
  const inspBarraNodos = document.getElementById("plan-insp-barra-nodos");
  const inspRowRoundRect = document.getElementById("plan-insp-row-roundrect");
  const inspRoundRtTL = document.getElementById("plan-insp-roundrect-tl");
  const inspRoundRtTR = document.getElementById("plan-insp-roundrect-tr");
  const inspRoundRtBR = document.getElementById("plan-insp-roundrect-br");
  const inspRoundRtBL = document.getElementById("plan-insp-roundrect-bl");
  const inspSaveBtn = document.getElementById("plan-insp-save-server");

  function inspectorSaveButtonDefaultLabel() {
    return inventoryMode ? "Guardar" : "Guardar posiciones";
  }

  function setInspectorSaveButtonLabel(text) {
    if (inspSaveBtn) {
      inspSaveBtn.textContent = text;
    }
  }

  /** Inventario: la etiqueta del equipo no se edita (refuerzo por navegadores táctiles). */
  function setPlanInspectorLabelEditable(editable) {
    if (!inspLabel) {
      return;
    }
    if (editable) {
      inspLabel.readOnly = false;
      inspLabel.removeAttribute("readonly");
      inspLabel.removeAttribute("aria-readonly");
      inspLabel.classList.remove("plan-inspector__label--locked");
    } else {
      inspLabel.readOnly = true;
      inspLabel.setAttribute("readonly", "readonly");
      inspLabel.setAttribute("aria-readonly", "true");
      inspLabel.classList.add("plan-inspector__label--locked");
    }
  }

  const barrasPopover = document.getElementById("plan-barras-popover");
  const equiposPopover = document.getElementById("plan-equipos-popover");
  const barrasPaletteBtn = document.getElementById("plan-btn-barras-palette");
  const equiposPaletteBtn = document.getElementById("plan-btn-equipos-palette");
  const barrasListEl = document.getElementById("plan-barras-list");
  const equiposListEl = document.getElementById("plan-equipos-list");
  const repetidoresPopover = document.getElementById("plan-repetidores-popover");
  const repetidoresPaletteBtn = document.getElementById("plan-btn-repetidores-palette");
  const repetidoresListEl = document.getElementById("plan-repetidores-list");
  const instalacionPopover = document.getElementById("plan-instalacion-popover");
  const instalacionPaletteBtn = document.getElementById("plan-btn-instalacion-palette");
  const instalacionPopoverListEl = document.getElementById("plan-instalacion-popover-list");
  const redPopover = document.getElementById("plan-red-popover");
  const redPaletteBtn = document.getElementById("plan-btn-red-palette");
  const redListEl = document.getElementById("plan-red-list");
  const cctvPopover = document.getElementById("plan-cctv-popover");
  const cctvPaletteBtn = document.getElementById("plan-btn-cctv-palette");
  const cctvListEl = document.getElementById("plan-cctv-list");
  const canvasWrap = canvasEl ? canvasEl.parentElement : null;
  let paletteDropLayerEl = document.getElementById("plan-palette-drop-layer");

  /** Misma pestaña que la página (evita localhost vs 127.0.0.1 o http vs https: cookies de sesión/CSRF no cruzan host). */
  function getPlacementsApiUrl() {
    var path = String((cfg && cfg.placementsPath) || "").trim();
    if (!path || path.indexOf("plano/placements") === -1) {
      var legacy = String((cfg && cfg.placementsUrl) || "").trim();
      if (!legacy) {
        return "";
      }
      if (/^https?:\/\//i.test(legacy)) {
        try {
          var u = new URL(legacy);
          path = u.pathname + (u.search || "");
        } catch (e0) {
          return legacy;
        }
      } else if (legacy.charAt(0) === "/") {
        path = legacy;
      } else {
        return legacy;
      }
    }
    if (path.indexOf("plano/placements") === -1) {
      return "";
    }
    var origin = "";
    try {
      if (typeof window !== "undefined" && window.location && window.location.protocol !== "file:") {
        origin = String(window.location.origin || "");
      }
    } catch (e1) {
      origin = "";
    }
    if (!origin) {
      return String((cfg && cfg.placementsUrl) || "").trim() || path;
    }
    return path.charAt(0) === "/" ? origin + path : origin + "/" + path.replace(/^\/+/, "");
  }

  let tool = "select";
  let isPanning = false;
  let lastPan = { x: 0, y: 0 };
  /** Módulo Barras: herramienta de dibujo (null = solo selección). */
  let barrasDrawKind = null;
  /** { kind, x0, y0 } mientras se arrastra una forma de barra (cuadrada, redondeada, etc.). */
  let barrasShapeDrag = null;
  /** Objeto Fabric temporal de vista previa (no se serializa). */
  let barrasShapePreview = null;
  /** Tras dibujar una forma: espera elección de catálogo Barras en el modal. */
  let pendingBarraFormaAssign = null;
  const BARRA_FORMA_STROKE = "#0f0f10";
  const BARRA_FORMA_STROKE_WIDTH = 2;
  /**
   * Pila de historial de Ductería para "Deshacer".
   * Cada entrada: { type: 'create' | 'delete' | 'modify', payload: {...} }
   *  - create:  { obj, snapshot }                      → undo: remueve `obj`
   *  - delete:  { snapshot }                           → undo: re-hidrata desde snapshot
   *  - modify:  { obj, before: snapshot, after: ... } → undo: aplica `before` al `obj`
   */
  const ductHistory = [];
  const DUCT_HISTORY_MAX = 60;
  /** Flag para evitar capturar mutaciones generadas por la propia acción de undo. */
  let ductHistorySuppressed = 0;

  /**
   * Historial del módulo Barras (zonas, barras, formas de barra).
   * Mismo modelo que ductHistory:
   *  - create: { obj, snapshot }   → undo: remueve `obj`
   *  - delete: { snapshot }        → undo: re-hidrata desde snapshot
   *  - modify: { obj, before }     → undo: aplica `before` al `obj`
   */
  const barrasHistory = [];
  const BARRAS_HISTORY_MAX = 60;
  let barrasHistorySuppressed = 0;
  /** Módulo Ductería‑cableado: herramienta de dibujo (null = solo selección). */
  let ductFormaDrawKind = null;
  /** Mientras se arrastra una forma de material de ductería (rectángulo redondeado). */
  let ductFormaShapeDrag = null;
  /** Estado tipo Pluma de Illustrator para la herramienta de línea (clic-clic). */
  let ductFormaPenState = null; /* { lastPoint: {x,y}, inheritedDuctType: {id,name,color}|null, startedFromExistingEndpoint: bool } */
  /** Objeto Fabric temporal de vista previa (no se serializa). */
  let ductFormaShapePreview = null;
  /** Tras dibujar una forma de ductería: espera elección de catálogo Material de ductería. */
  let pendingDuctFormaAssign = null;
  /** Color por defecto del trazo de la forma cuando aún no se asignó material. */
  const DUCT_FORMA_STROKE_DEFAULT = "#f97316";
  /** Grosor del trazo de las formas de material de ductería en el plano. */
  const DUCT_FORMA_STROKE_WIDTH = 3;
  /** Imagen del plano como objeto (no como setBackgroundImage: evita doble trazo / “fantasma” al editar equipos). */
  let bgFloorImage = null;
  /** Tamaño natural del plano (px). */
  let bgNaturalW = 0;
  let bgNaturalH = 0;
  let resizeTimer = null;
  let draggingFromPalette = null;
  /** Respaldo si dragend vacía el estado antes del drop (Safari / Chrome). */
  let pendingPaletteDropPayload = null;
  /** Modo tablet: tocar chip y luego el plano (el arrastre HTML5 es poco fiable en táctil). */
  let tapPlacePending = null;
  /** Admin escritorio: arrastrar con ratón al plano tras elegir pieza (catálogo cerrado). */
  let paletteCanvasDrag = null;
  /** Evita que un clic dispare justo después de un drag HTML5. */
  let paletteClickSuppressUntil = 0;
  window.__OBRA_PLAN_PLACEMENT_V = "placement-v21-chip-click-fix";
  /** Arrastre con ratón (mousedown → ghost → mouseup); fiable sobre Fabric.js. */
  let mousePaletteDrag = null;
  /** Entre mousedown en chip y mouseup: no cerrar el catálogo. */
  let paletteChipPointerDown = false;
  /** Tras armar en mouseup del chip, ignorar el click duplicado que desarmaría la pieza. */
  let chipPlaceArmSuppressClickUntil = 0;

  /** Estado compartido con plan-palette.js. */
  window.__OBRA_PLAN_INTERACTION = {
    paletteDragActive: function () {
      return !!draggingFromPalette || !!paletteCanvasDrag || !!mousePaletteDrag;
    },
    tapPlaceArmed: function () {
      return !!tapPlacePending;
    },
    shouldKeepCatalogOpen: function () {
      return (
        !!paletteChipPointerDown ||
        !!mousePaletteDrag ||
        !!draggingFromPalette ||
        !!pendingPaletteDropPayload ||
        !!tapPlacePending ||
        !!(paletteCanvasDrag && paletteCanvasDrag.armed)
      );
    },
    hideDropLayer: function () {
      hidePaletteDropLayer();
    },
    resetCatalogInteraction: function () {
      resetCatalogInteractionState();
    },
  };

  /** Limpia arrastre/capas que bloquean scroll y clics en el catálogo. */
  function resetCatalogInteractionState() {
    if (mousePaletteDrag && mousePaletteDrag.ghost && mousePaletteDrag.ghost.parentNode) {
      mousePaletteDrag.ghost.parentNode.removeChild(mousePaletteDrag.ghost);
    }
    mousePaletteDrag = null;
    paletteChipPointerDown = false;
    resetPaletteDragUi();
    hidePaletteDropLayer();
    if (rootEl) {
      rootEl.classList.remove("plan-view--mouse-palette-drag");
    }
  }

  function isPlanAdminEditor() {
    if (cfg && cfg.isPlanAdmin === true) {
      return true;
    }
    if (rootEl && rootEl.getAttribute("data-plan-can-edit") === "1") {
      return true;
    }
    if (rootEl && rootEl.classList.contains("plan-view--admin-editor")) {
      return true;
    }
    if (cfg && cfg.planCanEditCatalog === true) {
      return true;
    }
    if (cfg && cfg.authRole === "admin") {
      return true;
    }
    return !!(
      cfg &&
      cfg.planEditorReadOnly === false &&
      cfg.authRole === "admin" &&
      !inventoryMode &&
      !ductStudio &&
      !cableadoStudio &&
      !barrasMode
    );
  }

  /** Admin siempre puede arrastrar; otros perfiles solo en escritorio con ratón. */
  function shouldBindCatalogPointerDrag() {
    if (!rootEl || isPlanReadOnlyMode()) {
      return false;
    }
    if (isPlanAdminEditor()) {
      return true;
    }
    return !prefersPaletteTapToPlace();
  }

  /** Tablet: tocar chip y plano. Escritorio admin: arrastre HTML5 (+ clic como respaldo). */
  function prefersPaletteTapToPlace() {
    if (isPlanAdminEditor() && !isPlanCoarsePointer()) {
      return false;
    }
    if (isPlanCoarsePointer() && isPlanTabletViewport()) {
      return true;
    }
    return isPlanTouchCapable() && isPlanTabletViewport();
  }

  function paletteTapPlaceEnabled() {
    return prefersPaletteTapToPlace() || isPlanAdminEditor();
  }

  function ensurePaletteChipsDraggable() {
    /** Chrome no arrastra bien chips con role=button; usamos pointer drag + capa de drop. */
    const enableHtml5Drag = !isPlanAdminEditor() && !prefersPaletteTapToPlace();
    document.querySelectorAll(".plan-view .plan-barras-chip").forEach(function (ch) {
      ch.setAttribute("draggable", enableHtml5Drag ? "true" : "false");
    });
  }

  function ensurePaletteDropLayerElement() {
    if (paletteDropLayerEl) {
      return paletteDropLayerEl;
    }
    if (!stageEl || !shouldBindCatalogPointerDrag()) {
      return null;
    }
    let el = document.getElementById("plan-palette-drop-layer");
    if (!el) {
      el = document.createElement("div");
      el.id = "plan-palette-drop-layer";
      el.className = "plan-palette-drop-layer";
      el.setAttribute("aria-hidden", "true");
      el.hidden = true;
      const chrome = stageEl.querySelector(".plan-view__chrome");
      if (chrome) {
        stageEl.insertBefore(el, chrome);
      } else {
        stageEl.appendChild(el);
      }
    }
    paletteDropLayerEl = el;
    return el;
  }

  /** Enlaza clic/soltar en la capa de drop (idempotente). */
  function ensureDropLayerPlacementBound() {
    const layer = getActivePaletteDropLayer();
    if (!layer || layer.dataset.obraDropLayerPlaceBound === "1") {
      return;
    }
    layer.dataset.obraDropLayerPlaceBound = "1";
    function onDropLayerPlace(e) {
      if (!tapPlacePending || !paletteTapPlaceEnabled()) {
        return;
      }
      if (mousePaletteDrag && mousePaletteDrag.dragging) {
        return;
      }
      if (e.button != null && e.button !== 0 && e.type !== "click") {
        return;
      }
      if (!isPointerOverPlanCanvas(e)) {
        return;
      }
      placeFromCanvasEvent(e, tapPlacePending);
    }
    layer.addEventListener("click", onDropLayerPlace, true);
    layer.addEventListener("pointerup", onDropLayerPlace, true);
  }

  function showPaletteDropLayer() {
    /* Capa full-screen desactivada: quedaba encima del catálogo (z-index 550 > chrome 100). */
  }

  function hidePaletteDropLayer() {
    const layer = paletteDropLayerEl || document.getElementById("plan-palette-drop-layer");
    if (layer) {
      layer.hidden = true;
      layer.setAttribute("hidden", "");
      layer.classList.remove("is-active");
      layer.setAttribute("aria-hidden", "true");
    }
  }

  function getActivePaletteDropLayer() {
    return paletteDropLayerEl || document.getElementById("plan-palette-drop-layer");
  }

  function createPaletteDragGhost(chip) {
    const labelEl = chip && chip.querySelector ? chip.querySelector(".plan-barras-chip__label") : null;
    const ghost = document.createElement("div");
    ghost.className = "plan-palette-drag-ghost";
    ghost.setAttribute("aria-hidden", "true");
    ghost.textContent = labelEl ? String(labelEl.textContent || "").trim() : "Pieza";
    document.body.appendChild(ghost);
    return ghost;
  }

  function finishPalettePointerDrag(e) {
    if (!mousePaletteDrag) {
      return;
    }
    const state = mousePaletteDrag;
    paletteChipPointerDown = false;

    /* Solo colocar al soltar si hubo arrastre real sobre el lienzo (no sobre el catálogo). */
    if (state.dragging && isPointerOverPlanCanvas(e) && placeFromCanvasEvent(e, state.pending)) {
      clearMousePaletteDrag();
      return;
    }

    if (mousePaletteDrag && mousePaletteDrag.ghost && mousePaletteDrag.ghost.parentNode) {
      mousePaletteDrag.ghost.parentNode.removeChild(mousePaletteDrag.ghost);
    }
    mousePaletteDrag = null;
    if (rootEl) {
      rootEl.classList.remove("plan-view--mouse-palette-drag");
    }
    if (!tapPlacePending) {
      hidePaletteDropLayer();
    }

    armTapPlaceFromChip(state.chip, state.pending);
    setStatus(
      state.dragging
        ? "Pieza lista: haz clic en el plano (zona visible) para colocarla."
        : "Pieza elegida: haz clic en el plano para colocarla."
    );
  }

  function sameKeyFnForPending(pending) {
    if (!pending) {
      return function () {
        return false;
      };
    }
    return function () {
      if (pending.kind === "barra") {
        return sameTapPlacePending("barra", pending.id);
      }
      if (pending.kind === "equipo") {
        return sameTapPlacePending("equipo", pending.id, pending.isRepeater);
      }
      if (pending.kind === "equipoInstalacion") {
        return sameTapPlacePending("equipoInstalacion", pending.id, pending.isCctv);
      }
      if (pending.kind === "materialDucteria") {
        return sameTapPlacePending("materialDucteria", pending.id);
      }
      return false;
    };
  }

  /** Clic en chip del catálogo (captura en root, antes de guards del popover). */
  function bindAdminCatalogClickDelegate() {
    if (!rootEl || rootEl.dataset.obraCatalogChipClickBound === "1") {
      return;
    }
    rootEl.dataset.obraCatalogChipClickBound = "1";
    rootEl.addEventListener(
      "click",
      function (e) {
        if (!paletteTapPlaceEnabled() || planSmartphoneActive) {
          return;
        }
        const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip") : null;
        if (!chip || !rootEl.contains(chip)) {
          return;
        }
        if (!isPlanCatalogUiElement(chip)) {
          return;
        }
        const pending = parsePalettePendingFromChip(chip);
        if (!pending) {
          return;
        }
        if (Date.now() < paletteClickSuppressUntil) {
          return;
        }
        handlePaletteChipPlaceClick(chip, pending, sameKeyFnForPending(pending));
      },
      true
    );
  }

  /** Arma una pieza del catálogo para colocarla en el plano (clic en chip). */
  function handlePaletteChipPlaceClick(chip, pending, sameKeyFn) {
    if (!chip || !pending) {
      return;
    }
    if (Date.now() < chipPlaceArmSuppressClickUntil) {
      return;
    }
    if (typeof sameKeyFn === "function" && sameKeyFn()) {
      clearTapPlacePending();
      setStatus("");
      return;
    }
    armTapPlaceFromChip(chip, pending);
  }

  function canPlacePendingKind(pending) {
    if (!pending) {
      return false;
    }
    if (cableadoStudio) {
      return false;
    }
    if (
      ductStudio &&
      pending.kind !== "equipoInstalacion" &&
      pending.kind !== "materialDucteria"
    ) {
      return false;
    }
    return true;
  }

  function placeFromCanvasEvent(e, pending) {
    if (!canPlacePendingKind(pending)) {
      return false;
    }
    if (!guardPlacementsReadyForAdd()) {
      return false;
    }
    if (!isPointerOverPlanCanvas(e)) {
      return false;
    }
    let p = canvasPointerFromEvent(e);
    if (!p && typeof e.clientX === "number" && typeof e.clientY === "number") {
      p = clientXYToCanvasPoint(e.clientX, e.clientY);
    }
    if (!p) {
      setStatus("No se pudo ubicar el punto en el plano. Suelta sobre la imagen del plano.");
      return false;
    }
    placePalettePending(pending, p.x, p.y);
    closeCatalogPopovers(true);
    clearTapPlacePending();
    clearMousePaletteDrag();
    hidePaletteDropLayer();
    resetPaletteDragUi();
    setStatus("Pieza colocada.");
    window.setTimeout(function () {
      setStatus("");
    }, 1600);
    canvas.requestRenderAll();
    return true;
  }

  function clearMousePaletteDrag() {
    if (mousePaletteDrag && mousePaletteDrag.ghost && mousePaletteDrag.ghost.parentNode) {
      mousePaletteDrag.ghost.parentNode.removeChild(mousePaletteDrag.ghost);
    }
    mousePaletteDrag = null;
    if (!tapPlacePending) {
      hidePaletteDropLayer();
    }
    if (rootEl) {
      rootEl.classList.remove("plan-view--mouse-palette-drag");
    }
  }

  function positionPaletteDragGhost(ghost, clientX, clientY) {
    if (!ghost) {
      return;
    }
    ghost.style.left = clientX + "px";
    ghost.style.top = clientY + "px";
  }

  /**
   * Arrastre al plano (admin y escritorio): mousedown en chip → ghost → mouseup en capa de drop.
   */
  function bindMousePaletteDrag() {
    if (!shouldBindCatalogPointerDrag()) {
      return;
    }
    if (rootEl.dataset.obraMousePaletteBound === "1") {
      return;
    }
    rootEl.dataset.obraMousePaletteBound = "1";
    ensurePaletteDropLayerElement();

    function onCatalogDragStart(e) {
      if (isPlanReadOnlyMode()) {
        return;
      }
      const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip") : null;
      if (!chip || !rootEl.contains(chip)) {
        return;
      }
      if (e.button != null && e.button !== 0) {
        return;
      }
      const pending = parsePalettePendingFromChip(chip);
      if (!pending) {
        return;
      }

      clearMousePaletteDrag();
      paletteChipPointerDown = true;

      const ghost = createPaletteDragGhost(chip);
      ghost.style.display = "none";
      mousePaletteDrag = {
        pending: pending,
        chip: chip,
        ghost: ghost,
        x0: e.clientX,
        y0: e.clientY,
        dragging: false,
      };
      setStatus("Arrastra al plano y suelta, o suelta aquí y haz clic en el plano.");
    }

    function onCatalogDragMove(e) {
      if (!mousePaletteDrag) {
        return;
      }
      if (!mousePaletteDrag.dragging) {
        const dx = e.clientX - mousePaletteDrag.x0;
        const dy = e.clientY - mousePaletteDrag.y0;
        if (dx * dx + dy * dy < 4) {
          return;
        }
        mousePaletteDrag.dragging = true;
        mousePaletteDrag.ghost.style.display = "block";
        if (rootEl) {
          rootEl.classList.add("plan-view--mouse-palette-drag");
        }
        try {
          e.preventDefault();
        } catch (ePrev) {
          /* ignore */
        }
      }
      positionPaletteDragGhost(mousePaletteDrag.ghost, e.clientX, e.clientY);
    }

    function onCatalogDragEnd(e) {
      if (!mousePaletteDrag) {
        return;
      }
      if (e.button != null && e.button !== 0 && e.type === "mouseup") {
        return;
      }
      finishPalettePointerDrag(e);
    }

    rootEl.addEventListener("mousedown", onCatalogDragStart, true);
    document.addEventListener("mousemove", onCatalogDragMove, true);
    document.addEventListener("mouseup", onCatalogDragEnd, true);

    const dropLayer = getActivePaletteDropLayer();
    if (dropLayer) {
      dropLayer.addEventListener("mouseup", onCatalogDragEnd, true);
    }

    rootEl.addEventListener(
      "pointerdown",
      function (e) {
        if (e.pointerType === "mouse") {
          return;
        }
        onCatalogDragStart(e);
      },
      true
    );
    document.addEventListener(
      "pointermove",
      function (e) {
        if (!mousePaletteDrag || e.pointerType === "mouse") {
          return;
        }
        onCatalogDragMove(e);
      },
      true
    );
    document.addEventListener(
      "pointerup",
      function (e) {
        if (!mousePaletteDrag || e.pointerType === "mouse") {
          return;
        }
        onCatalogDragEnd(e);
      },
      true
    );
  }

  function isPlanCatalogUiElement(node) {
    if (!node || !node.closest) {
      return false;
    }
    return !!(
      node.closest(".plan-barras-popover") ||
      node.closest(".plan-barras-chip") ||
      node.closest(".plan-dock") ||
      node.closest("[data-obra-palette-toggle]")
    );
  }

  function clientXYToCanvasPoint(clientX, clientY) {
    if (!canvas || !canvas.upperCanvasEl) {
      return null;
    }
    if (typeof clientX !== "number" || typeof clientY !== "number") {
      return null;
    }
    try {
      const fakeEv = { clientX: clientX, clientY: clientY };
      const p = canvas.getPointer(fakeEv);
      if (p && Number.isFinite(p.x) && Number.isFinite(p.y)) {
        return p;
      }
    } catch (eFake) {
      /* ignore */
    }
    try {
      const el = canvas.upperCanvasEl;
      const rect = el.getBoundingClientRect();
      const rel = new fabric.Point(clientX - rect.left, clientY - rect.top);
      const vpt = canvas.viewportTransform || [1, 0, 0, 1, 0, 0];
      const inv =
        typeof fabric.util.invertTransform === "function"
          ? fabric.util.invertTransform(vpt)
          : null;
      if (inv && typeof fabric.util.transformPoint === "function") {
        const p2 = fabric.util.transformPoint(rel, inv);
        if (p2 && Number.isFinite(p2.x) && Number.isFinite(p2.y)) {
          return p2;
        }
      }
    } catch (eMat) {
      /* ignore */
    }
    return null;
  }

  function canvasPointerFromEvent(e) {
    if (!canvas || !e) {
      return null;
    }
    try {
      const p = canvas.getPointer(e);
      if (p && Number.isFinite(p.x) && Number.isFinite(p.y)) {
        return p;
      }
    } catch (ePtr) {
      /* ignore */
    }
    if (typeof e.clientX === "number" && typeof e.clientY === "number") {
      const pClient = clientXYToCanvasPoint(e.clientX, e.clientY);
      if (pClient) {
        return pClient;
      }
    }
    const upper = canvas.upperCanvasEl;
    if (!upper || typeof e.clientX !== "number" || typeof e.clientY !== "number") {
      return null;
    }
    try {
      if (typeof fabric.util !== "undefined" && typeof fabric.util.getPointer === "function") {
        const p2 = fabric.util.getPointer(e, upper);
        if (p2 && Number.isFinite(p2.x) && Number.isFinite(p2.y)) {
          return p2;
        }
      }
    } catch (ePtr2) {
      /* ignore */
    }
    return clientXYToCanvasPoint(e.clientX, e.clientY);
  }

  /** true si el puntero está sobre dock, popover u otro UI del catálogo (no es zona de colocación). */
  function isPointerOverPlanCatalogUi(e) {
    const x = e.clientX;
    const y = e.clientY;
    if (typeof x !== "number" || typeof y !== "number") {
      return isPlanCatalogUiElement(e && e.target);
    }
    if (isPlanCatalogUiElement(e.target)) {
      return true;
    }
    if (!rootEl) {
      return false;
    }
    const catalogPanels = rootEl.querySelectorAll(
      ".plan-barras-popover:not([hidden]), .plan-dock, .plan-floating-cluster"
    );
    for (let i = 0; i < catalogPanels.length; i++) {
      const panel = catalogPanels[i];
      if (!panel || panel.hidden) {
        continue;
      }
      const r = panel.getBoundingClientRect();
      if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) {
        return true;
      }
    }
    return false;
  }

  /** Solo el lienzo Fabric (o la capa de drop fuera del catálogo), nunca el stage completo ni el popover. */
  function isPointerOverPlanCanvas(e) {
    if (isPointerOverPlanCatalogUi(e)) {
      return false;
    }
    const x = e.clientX;
    const y = e.clientY;
    if (typeof x !== "number" || typeof y !== "number") {
      return !!canvas;
    }
    const canvasEls = [canvas && canvas.upperCanvasEl, canvas && canvas.lowerCanvasEl].filter(Boolean);
    for (let i = 0; i < canvasEls.length; i++) {
      const r = canvasEls[i].getBoundingClientRect();
      if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) {
        return true;
      }
    }
    const dropLayer = getActivePaletteDropLayer();
    if (dropLayer && dropLayer.classList.contains("is-active")) {
      const rDrop = dropLayer.getBoundingClientRect();
      if (x >= rDrop.left && x <= rDrop.right && y >= rDrop.top && y <= rDrop.bottom) {
        return true;
      }
    }
    return false;
  }

  /** Clic en el plano con pieza ya elegida. */
  function bindCanvasTapPlace() {
    if (!canvas) {
      return;
    }
    const targets = [
      canvas.upperCanvasEl,
      canvas.lowerCanvasEl,
      canvasWrap,
      getActivePaletteDropLayer(),
    ].filter(Boolean);
    targets.forEach(function (el) {
      if (el.dataset.obraCanvasTapBound === "1") {
        return;
      }
      el.dataset.obraCanvasTapBound = "1";
      function onCanvasPlacePointer(e) {
        if (!tapPlacePending || !paletteTapPlaceEnabled()) {
          return;
        }
        if (mousePaletteDrag && mousePaletteDrag.dragging) {
          return;
        }
        if (draggingFromPalette || pendingPaletteDropPayload) {
          return;
        }
        if (e.button != null && e.button !== 0) {
          return;
        }
        if (barrasMode && barrasDrawKind && tool === "select") {
          return;
        }
        if (!placeFromCanvasEvent(e, tapPlacePending)) {
          return;
        }
        try {
          e.preventDefault();
          e.stopPropagation();
        } catch (eTapStop) {
          /* ignore */
        }
      }
      el.addEventListener("mousedown", onCanvasPlacePointer, true);
      el.addEventListener("pointerdown", onCanvasPlacePointer, true);
    });
  }

  /** Un solo listener: protege catálogo; admin no cierra al clic fuera. */
  function bindPlanCatalogDismiss() {
    document.addEventListener(
      "mousedown",
      function (e) {
        const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip") : null;
        const inCatalogUi = isPlanCatalogUiElement(e.target);

        if (
          chip &&
          rootEl &&
          rootEl.contains(chip) &&
          isPlanAdminEditor() &&
          !prefersPaletteTapToPlace()
        ) {
          paletteChipPointerDown = true;
          return;
        }

        if (inCatalogUi) {
          if (chip && rootEl && rootEl.contains(chip)) {
            paletteChipPointerDown = true;
          }
          return;
        }

        paletteChipPointerDown = false;

        /* Admin escritorio: el catálogo solo se cierra con Esc, botón del dock o tras colocar. */
        if (isPlanAdminEditor() && !prefersPaletteTapToPlace()) {
          return;
        }

        if (
          window.__OBRA_PLAN_INTERACTION &&
          typeof window.__OBRA_PLAN_INTERACTION.shouldKeepCatalogOpen === "function" &&
          window.__OBRA_PLAN_INTERACTION.shouldKeepCatalogOpen()
        ) {
          return;
        }
        if (
          isBarrasPopoverOpen() ||
          isEquiposPopoverOpen() ||
          isRepetidoresPopoverOpen() ||
          isInstalacionPopoverOpen() ||
          isRedPopoverOpen() ||
          isCctvPopoverOpen()
        ) {
          closeCatalogPopovers(false);
        }
      },
      true
    );
  }

  function bindAdminPaletteCanvasDrag() {
    /* Arrastre admin vía HTML5 nativo (dragstart/drop). */
  }

  function bindAdminCatalogChipHandlers() {
    ensurePaletteChipsDraggable();
  }

  function markPaletteDragStart(kind, payload) {
    draggingFromPalette = kind;
    pendingPaletteDropPayload = payload || null;
  }

  function clearPaletteDragState() {
    draggingFromPalette = null;
    pendingPaletteDropPayload = null;
  }

  function parsePalettePendingFromChip(chip) {
    if (!chip) return null;

    if (chip.classList.contains("plan-barras-chip--equipo-instalacion")) {
      const id = parseInt(String(chip.getAttribute("data-equipo-id") || "0"), 10);
      if (!(id > 0)) return null;
      const name = String(chip.getAttribute("data-equipo-name") || "");
      const isCctv = String(chip.getAttribute("data-equipo-cctv") || "") === "1";
      return { kind: "equipoInstalacion", id: id, name: name, isCctv: isCctv };
    }
    if (chip.classList.contains("plan-barras-chip--equipo")) {
      const id = parseInt(String(chip.getAttribute("data-equipo-id") || "0"), 10);
      if (!(id > 0)) return null;
      const name = String(chip.getAttribute("data-equipo-name") || "");
      const isRepeater = repetidoresListEl && repetidoresListEl.contains(chip);
      return { kind: "equipo", id: id, name: name, isRepeater: !!isRepeater };
    }
    if (chip.classList.contains("plan-barras-chip--material-ducteria")) {
      const mid = parseInt(String(chip.getAttribute("data-duct-type-id") || "0"), 10);
      if (!(mid > 0)) return null;
      const mname = String(chip.getAttribute("data-duct-type-name") || "");
      return { kind: "materialDucteria", id: mid, name: mname };
    }
    if (!chip.classList.contains("plan-barras-chip--equipo")) {
      const id = parseInt(String(chip.getAttribute("data-barra-id") || "0"), 10);
      if (!(id > 0)) return null;
      const name = String(chip.getAttribute("data-barra-name") || "");
      return { kind: "barra", id: id, name: name };
    }
    return null;
  }

  function placePalettePending(pending, px, py) {
    if (!pending) return;
    if (pending.kind === "barra") {
      addBarraAtCanvasPoint(px, py, pending.id, pending.name);
    } else if (pending.kind === "equipo") {
      addEquipoAtCanvasPoint(px, py, pending.id, pending.name, !!pending.isRepeater);
    } else if (pending.kind === "equipoInstalacion") {
      addEquipoInstalacionAtCanvasPoint(px, py, pending.id, pending.name, !!pending.isCctv);
    } else if (pending.kind === "materialDucteria") {
      addMaterialDucteriaAtCanvasPoint(px, py, pending.id, pending.name);
    }
  }

  function createPalettePreviewGroup(pending) {
    if (!pending || !canvas) return null;
    try {
      if (pending.kind === "barra") {
        const cat = barraCatalogRow(pending.id);
        return barraGroupFromRow({
          id: null,
          pos_x: 0,
          pos_y: 0,
          item_type: "barra",
          label: pending.name,
          meta: cat ? { barra_id: pending.id, barra_name: pending.name } : { barra_id: pending.id },
        });
      }
      if (pending.kind === "equipo") {
        const cat = equipoCatalogRow(pending.id);
        return equipoGroupFromRow({
          id: null,
          pos_x: 0,
          pos_y: 0,
          item_type: "equipo",
          label: pending.name,
          meta: {
            equipo_id: pending.id,
            equipo_name: pending.name,
            equipo_is_repetidor: pending.isRepeater ? 1 : 0,
          },
        });
      }
      if (pending.kind === "equipoInstalacion") {
        const cat = equipoCatalogRow(pending.id);
        const cctv = !!pending.isCctv;
        return equipoInstalacionGroupFromRow({
          id: null,
          pos_x: 0,
          pos_y: 0,
          item_type: "equipo_instalacion",
          label: pending.name,
          meta: {
            equipo_id: pending.id,
            equipo_name: pending.name,
            equipo_is_cctv: cctv ? 1 : 0,
            equipo_is_instalacion: cctv ? 0 : 1,
          },
        });
      }
      if (pending.kind === "materialDucteria") {
        const cat = materialDucteriaCatalogRow(pending.id);
        return materialDucteriaGroupFromRow({
          id: null,
          pos_x: 0,
          pos_y: 0,
          item_type: "material_ducteria",
          label: pending.name,
          meta: { duct_type_id: pending.id, duct_type_name: pending.name },
        });
      }
    } catch (ePrev) {
      return null;
    }
    return null;
  }

  function clearPaletteCanvasDrag() {
    if (paletteCanvasDrag && paletteCanvasDrag.preview) {
      try {
        canvas.remove(paletteCanvasDrag.preview);
      } catch (eRm) {
        /* ignore */
      }
    }
    paletteCanvasDrag = null;
    if (rootEl) {
      rootEl.classList.remove("plan-view--palette-canvas-drag");
    }
    document.querySelectorAll(".plan-barras-chip--place-armed").forEach(function (el) {
      el.classList.remove("plan-barras-chip--place-armed");
    });
    canvas.requestRenderAll();
  }

  function updatePaletteCanvasDragPreview(ev) {
    if (!paletteCanvasDrag || !paletteCanvasDrag.armed) return;
    if (!paletteCanvasDrag.preview) return;
    try {
      const p = canvasPointerFromEvent(ev);
      if (!p) return;
      paletteCanvasDrag.preview.set({ left: p.x, top: p.y });
      paletteCanvasDrag.preview.setCoords();
      canvas.requestRenderAll();
    } catch (ePrevMove) {
      /* ignore */
    }
  }

  function armPaletteCanvasDragFromChip(chip, ev) {
    const pending = parsePalettePendingFromChip(chip);
    if (!pending) return false;

    clearPaletteCanvasDrag();
    tool = "select";
    applyToolMode();

    document.querySelectorAll(".plan-barras-chip--place-armed").forEach(function (el) {
      el.classList.remove("plan-barras-chip--place-armed");
    });
    chip.classList.add("plan-barras-chip--place-armed");

    const preview = createPalettePreviewGroup(pending);
    paletteCanvasDrag = Object.assign({ armed: true, preview: preview }, pending);
    if (rootEl) {
      rootEl.classList.add("plan-view--palette-canvas-drag");
    }
    if (preview) {
      preview.set({ opacity: 0.7, selectable: false, evented: false, excludeFromExport: true });
      canvas.add(preview);
      canvas.bringToFront(preview);
    } else {
      setStatus("Arrastra al plano y suelta para colocar. Esc cancela.");
    }
    if (ev) {
      updatePaletteCanvasDragPreview(ev);
    }
    setStatus("Mantén pulsado, arrastra al plano y suelta el ratón para colocar. Esc cancela.");
    return true;
  }

  function placeArmedPaletteOnCanvas(ev) {
    if (!paletteCanvasDrag || !paletteCanvasDrag.armed) return false;
    if (!isPointerOverPlanCanvas(ev)) return false;
    if (!guardPlacementsReadyForAdd()) return false;
    const pendingUp = paletteCanvasDrag;
    let p;
    try {
      p = canvasPointerFromEvent(ev);
    } catch (ePtr) {
      return false;
    }
    if (!p) {
      return false;
    }
    clearPaletteCanvasDrag();
    if (cableadoStudio) {
      setStatus("");
      return true;
    }
    if (
      ductStudio &&
      pendingUp.kind !== "equipoInstalacion" &&
      pendingUp.kind !== "materialDucteria"
    ) {
      setStatus("");
      return true;
    }
    placePalettePending(pendingUp, p.x, p.y);
    closeCatalogPopovers(true);
    setStatus("");
    return true;
  }

  /** Arrastre HTML5 al plano (admin escritorio y demás modos con ratón). */
  function handleDocumentPaletteDragStart(e) {
    if (prefersPaletteTapToPlace() || isPlanAdminEditor()) return;
    const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip") : null;
    if (!chip || !rootEl || !rootEl.contains(chip)) return;
    if (chip.getAttribute("draggable") === "false") return;

    const pending = parsePalettePendingFromChip(chip);
    if (!pending) return;

    clearTapPlacePending();

    const payload = JSON.stringify(
      pending.kind === "barra"
        ? { k: "obraBarra", id: pending.id, name: pending.name }
        : pending.kind === "equipo"
          ? {
              k: "obraEquipo",
              id: pending.id,
              name: pending.name,
              r: pending.isRepeater ? 1 : 0,
            }
          : pending.kind === "equipoInstalacion"
            ? {
                k: "obraEquipoInstalacion",
                id: pending.id,
                name: pending.name,
                cctv: pending.isCctv ? 1 : 0,
              }
            : { k: "obraMaterialDucteria", id: pending.id, name: pending.name }
    );

    e.dataTransfer.setData("text/plain", payload);
    e.dataTransfer.effectAllowed = "copy";
    markPaletteDragStart(pending.kind, payload);
    setPaletteDraggingUi(true);
    paletteChipPointerDown = true;
    paletteClickSuppressUntil = Date.now() + 400;
    if (rootEl) {
      rootEl.classList.add("plan-view--html5-palette-drag");
    }
    setStatus("Arrastra la pieza al plano y suéltala para colocarla. Esc cancela.");
  }
  /** En ductería las barras de referencia inician ocultas (mismo criterio que POS / Wi‑Fi / CCTV). */
  let planBarrasLayerVisible = !ductStudio;
  /** Módulos Barras y Ductería‑cableado: piezas POS / Wi‑Fi / CCTV ocultas por defecto; el usuario las activa desde los toggles del dock izquierdo. */
  let planEquiposLayerVisible = !barrasMode && !ductStudio;
  let planRepetidoresLayerVisible = !barrasMode && !ductStudio;
  let planMaterialDucteriaLayerVisible = true;
  let planEquipoInstalacionLayerVisible = true;
  /** Visibilidad solo de piezas CCTV (customType planEquipoInstalacion + isCctvPlacement). */
  let planEquipoCctvLayerVisible = !barrasMode && !ductStudio;

  /** Piezas material_ducteria: solo visibles en Ductería — cableado; en Plano persisten pero no se muestran. */
  function materialDucteriaEffectiveVisible() {
    return ductStudio && planMaterialDucteriaLayerVisible;
  }

  /**
   * Módulo Barras: equipos POS / repetidores / red / CCTV solo se visualizan (mismas capas que en Plano),
   * no se pueden seleccionar ni mover.
   */
  function applyBarrasModuleEquipoViewOnly() {
    if (!barrasMode) return;
    canvas.getObjects().forEach(function (o) {
      if (o.customType === "planEquipo") {
        const show = o.isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible;
        o.set({ visible: show, selectable: false, evented: false });
      } else if (o.customType === "planEquipoInstalacion") {
        const showI = planInstOrCctvLayerVisibleForObject(o);
        o.set({ visible: showI, selectable: false, evented: false });
      }
    });
    const active = canvas.getActiveObject();
    if (
      active &&
      (active.customType === "planEquipo" || active.customType === "planEquipoInstalacion")
    ) {
      canvas.discardActiveObject();
      hideInspector();
    }
  }

  let placementsHydrating = false;
  /** >0 mientras Fabric actualiza grupo por ícono SVG (addWithUpdate): ignorar object:modified para no hacer POST fantasma. */
  let placementSilentFabricUpdates = 0;
  let placementsSaveTimer = null;
  const PLACEMENT_SAVE_DEBOUNCE_MS = 550;
  let placementsSaveInFlight = false;
  let placementsSaveQueued = false;
  /** Evita arrastrar equipos antes de resolver el primer GET de colocaciones (y carrera con loadPlacements). */
  let placementsFromServerReady = !getPlacementsApiUrl();
  /** Si el usuario añade piezas mientras vuela el GET inicial, no pisar el lienzo con loadPlacements (clear). */
  let lastPlacementLocalMutationAt = 0;

  function bumpPlacementLocalMutation() {
    lastPlacementLocalMutationAt = Date.now();
  }

  function guardPlacementsReadyForAdd() {
    if (isPlanReadOnlyMode()) {
      setStatus(
        planSmartphoneActive
          ? "Vista móvil solo lectura: no puedes modificar el plano."
          : "Solo lectura: no puedes añadir piezas al plano."
      );
      return false;
    }
    if (!getPlacementsApiUrl() || placementsFromServerReady) {
      return true;
    }
    setStatus("Espera a que carguen las posiciones del plano…");
    return false;
  }

  function planInstOrCctvLayerVisibleForObject(o) {
    if (!o || o.customType !== "planEquipoInstalacion") {
      return true;
    }
    return o.isCctvPlacement ? planEquipoCctvLayerVisible : planEquipoInstalacionLayerVisible;
  }

  const canvas = new fabric.Canvas("plan-canvas", {
    selection: !planEditorReadOnly || planInstaladorRequestMode,
    preserveObjectStacking: true,
    backgroundColor: "#ffffff",
    uniformScaling: false,
  });

  function setPaletteDraggingUi(active) {
    if (rootEl) {
      rootEl.classList.toggle("plan-view--palette-dragging", !!active);
    }
  }

  /** Limpia arrastre de catálogo; evita que quede bloqueando clics en el lienzo. */
  function resetPaletteDragUi() {
    clearPaletteDragState();
    clearPaletteCanvasDrag();
    setPaletteDraggingUi(false);
    if (rootEl) {
      rootEl.classList.remove("plan-view--html5-palette-drag");
    }
    paletteChipPointerDown = false;
  }

  function canvasWrapNeedsPointerEvents() {
    return isPlanAdminEditor() || barrasMode || ductStudio || cableadoStudio;
  }

  /** Fabric crea capas que cubren el stage; el wrap debe recibir clic en plano y barras. */
  function stackPlanUiAboveFabric() {
    const wrapInteractive = canvasWrapNeedsPointerEvents();
    if (canvasWrap) {
      canvasWrap.style.pointerEvents = wrapInteractive ? "auto" : "none";
      canvasWrap.style.zIndex = wrapInteractive ? "10" : "0";
      const cc = canvasWrap.querySelector(".canvas-container");
      if (cc) {
        cc.style.pointerEvents = wrapInteractive ? "auto" : "none";
        cc.style.zIndex = wrapInteractive ? "10" : "0";
      }
    }
    [canvas.lowerCanvasEl, canvas.upperCanvasEl].forEach(function (c) {
      if (!c) return;
      c.style.pointerEvents = "auto";
      c.style.zIndex = "1";
    });
    if (typeof bindPaletteDropTargets === "function") {
      bindPaletteDropTargets();
    }
  }
  stackPlanUiAboveFabric();

  if (inventoryMode) {
    try {
      if (canvas.upperCanvasEl) {
        canvas.upperCanvasEl.style.touchAction = "none";
      }
      if (canvas.lowerCanvasEl) {
        canvas.lowerCanvasEl.style.touchAction = "none";
      }
    } catch (eInvTouch) {
      /* ignore */
    }
  }

  function isPlanEquipoLikeObject(o) {
    return (
      !!o &&
      (o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria")
    );
  }

  function isPlanDuctStudioEditableObject(o) {
    return (
      !!o &&
      (o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma")
    );
  }

  function isPlanPlacementObject(o) {
    return (
      !!o &&
      (o.customType === "planMarker" ||
        o.customType === "planBarra" ||
        o.customType === "planBarraForma" ||
        o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma")
    );
  }

  /** Fabric 5: type suele ser "activeSelection"; en algunos builds conviene instanceof. */
  function isFabricActiveSelection(o) {
    if (!o || typeof o.getObjects !== "function") {
      return false;
    }
    if (String(o.type || "").toLowerCase() === "activeselection") {
      return true;
    }
    try {
      return Boolean(typeof fabric !== "undefined" && fabric.ActiveSelection && o instanceof fabric.ActiveSelection);
    } catch (eAs) {
      return false;
    }
  }

  function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg || "";
  }

  /**
   * Misma geometría que layoutFloorImage: escala s y esquina superior izquierda del plano en el lienzo.
   * Sirve para anclar equipos/barras/marcadores al dibujo (no a píxeles de canvas que cambian al redimensionar).
   */
  function getFloorImageLayout() {
    if (!bgFloorImage || !cfg.hasImage) return null;
    const cw = canvas.getWidth();
    const ch = canvas.getHeight();
    if (cw < 2 || ch < 2) return null;
    const srcW = bgNaturalW > 0 ? bgNaturalW : 1;
    const srcH = bgNaturalH > 0 ? bgNaturalH : 1;
    const s = Math.min(cw / srcW, ch / srcH) * 0.96;
    const dispW = srcW * s;
    const dispH = srcH * s;
    return {
      s,
      floorLeft: (cw - dispW) / 2,
      floorTop: (ch - dispH) / 2,
      dispW,
      dispH,
      srcW,
      srcH,
    };
  }

  function layoutFloorImage() {
    if (!bgFloorImage || !cfg.hasImage) return;
    const L = getFloorImageLayout();
    if (!L) return;
    bgFloorImage.set({
      originX: "left",
      originY: "top",
      left: L.floorLeft,
      top: L.floorTop,
      scaleX: L.s,
      scaleY: L.s,
      selectable: false,
      evented: false,
      hasControls: false,
      hasBorders: false,
      lockMovementX: true,
      lockMovementY: true,
      hoverCursor: "default",
      objectCaching: true,
    });
    bgFloorImage.setCoords();
    try {
      canvas.sendToBack(bgFloorImage);
    } catch (err) {
      /* ignore */
    }
  }

  /** Misma origen: sin crossOrigin (evita fallos en Safari con SVG/imagen local). CDN: anonymous. */
  function fabricImageFromUrlOpts(url) {
    try {
      const abs = new URL(String(url || ""), window.location.href).href;
      const loc = new URL(window.location.href);
      if (abs.indexOf(loc.origin + "/") === 0 || abs === loc.origin) {
        return {};
      }
    } catch (err) {
      /* ignore */
    }
    return { crossOrigin: "anonymous" };
  }

  function applyBackground(url, cb) {
    function finishLoadFailed(message) {
      if (bgFloorImage) {
        try {
          canvas.remove(bgFloorImage);
        } catch (eRm) {
          /* ignore */
        }
        bgFloorImage = null;
      }
      bgNaturalW = 0;
      bgNaturalH = 0;
      setEmptyVisible(true);
      setStatus(message);
      canvas.requestRenderAll();
      if (cb) cb();
    }

    if (!url) {
      finishLoadFailed("Sube un plano para habilitar el fondo.");
      return;
    }

    let settled = false;
    const loadTimeout = window.setTimeout(function () {
      if (settled) return;
      settled = true;
      finishLoadFailed("La imagen del plano tardó demasiado en cargar. Revisa la conexión o vuelve a subirla.");
    }, 45000);

    fabric.Image.fromURL(
      url,
      function (img) {
        if (settled) return;
        settled = true;
        window.clearTimeout(loadTimeout);

        if (!img) {
          finishLoadFailed("No se pudo cargar la imagen del plano. Pulsa + y vuelve a subir el archivo.");
          return;
        }

        try {
          if (typeof canvas.setBackgroundImage === "function") {
            canvas.setBackgroundImage(null);
          }
        } catch (err) {
          /* ignore */
        }
        if (bgFloorImage) {
          try {
            canvas.remove(bgFloorImage);
          } catch (e2) {
            /* ignore */
          }
          bgFloorImage = null;
        }
        bgFloorImage = img;
        bgFloorImage.customType = "planFloorBg";
        const el = img._element || (typeof img.getElement === "function" ? img.getElement() : null);
        if (el && el.naturalWidth > 0 && el.naturalHeight > 0) {
          bgNaturalW = el.naturalWidth;
          bgNaturalH = el.naturalHeight;
        } else {
          bgNaturalW = Number(img.width) || 0;
          bgNaturalH = Number(img.height) || 0;
        }
        if (bgNaturalW < 1 || bgNaturalH < 1) {
          finishLoadFailed("La imagen del plano no es válida o está dañada. Súbela de nuevo.");
          return;
        }
        setEmptyVisible(false);
        canvas.add(bgFloorImage);
        layoutFloorImage();
        stackPlanUiAboveFabric();
        canvas.requestRenderAll();
        if (cb) cb();
      },
      fabricImageFromUrlOpts(url)
    );
  }

  function reflowAnchoredPlacements() {
    const L = getFloorImageLayout();
    if (!L) return;
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      const isLineForma =
        o &&
        o.customType === "planMaterialDucteriaForma" &&
        String(o.materialDucteriaFormaKind || "").toLowerCase() === "line";
      if (isLineForma && o._lineImageEndpoints) {
        const ep = o._lineImageEndpoints;
        const nx1 = L.floorLeft + Number(ep.ix1) * L.s;
        const ny1 = L.floorTop + Number(ep.iy1) * L.s;
        const nx2 = L.floorLeft + Number(ep.ix2) * L.s;
        const ny2 = L.floorTop + Number(ep.iy2) * L.s;
        if (
          Number.isFinite(nx1) &&
          Number.isFinite(ny1) &&
          Number.isFinite(nx2) &&
          Number.isFinite(ny2)
        ) {
          const minX = Math.min(nx1, nx2);
          const minY = Math.min(ny1, ny2);
          const wPx = Math.abs(nx2 - nx1);
          const hPx = Math.abs(ny2 - ny1);
          o.set({
            x1: nx1,
            y1: ny1,
            x2: nx2,
            y2: ny2,
            left: minX,
            top: minY,
            width: wPx,
            height: hPx,
            scaleX: 1,
            scaleY: 1,
            angle: 0,
          });
          if (o.setCoords) {
            o.setCoords(true);
          }
        }
        return;
      }
      const pa = o._planAnchor;
      if (!pa || !Number.isFinite(Number(pa.ix)) || !Number.isFinite(Number(pa.iy))) return;
      const sxN = Number(pa.sx_n) > 0 ? Number(pa.sx_n) : 1;
      const syN = Number(pa.sy_n) > 0 ? Number(pa.sy_n) : 1;
      const angKeep = planObjectRotationForReadout(o);
      o.set({
        left: L.floorLeft + Number(pa.ix) * L.s,
        top: L.floorTop + Number(pa.iy) * L.s,
        scaleX: sxN * L.s,
        scaleY: syN * L.s,
        angle: Number.isFinite(angKeep) ? angKeep : 0,
      });
      if (o.setCoords) {
        o.setCoords(true);
      }
    });
  }

  /** Antes de cambiar tamaño del lienzo: fija plan_anchor desde la posición actual (evita que reflow revierta arrastres). */
  function syncPlanAnchorsFromCanvasLayout() {
    const Lsync = getFloorImageLayout();
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      const isLineForma =
        o &&
        o.customType === "planMaterialDucteriaForma" &&
        String(o.materialDucteriaFormaKind || "").toLowerCase() === "line";
      if (isLineForma) {
        if (Lsync && Lsync.s > 0) {
          const e = lineEndpointsInCanvas(o);
          let cx1, cy1, cx2, cy2;
          if (e) {
            cx1 = e.x1;
            cy1 = e.y1;
            cx2 = e.x2;
            cy2 = e.y2;
          } else {
            const lf = Number(o.left) || 0;
            const tp = Number(o.top) || 0;
            const sx = Math.abs(Number(o.scaleX) || 1);
            const sy = Math.abs(Number(o.scaleY) || 1);
            cx1 = lf + (Number(o.x1) || 0) * sx;
            cy1 = tp + (Number(o.y1) || 0) * sy;
            cx2 = lf + (Number(o.x2) || 0) * sx;
            cy2 = tp + (Number(o.y2) || 0) * sy;
          }
          o._lineImageEndpoints = {
            ix1: (cx1 - Lsync.floorLeft) / Lsync.s,
            iy1: (cy1 - Lsync.floorTop) / Lsync.s,
            ix2: (cx2 - Lsync.floorLeft) / Lsync.s,
            iy2: (cy2 - Lsync.floorTop) / Lsync.s,
          };
        }
        try {
          delete o._planAnchor;
        } catch (eSyL) {
          o._planAnchor = undefined;
        }
        return;
      }
      const pa = planAnchorPayloadFromObject(o);
      if (pa) {
        o._planAnchor = pa;
      } else {
        try {
          delete o._planAnchor;
        } catch (eSync) {
          o._planAnchor = undefined;
        }
      }
    });
  }

  function fitStage() {
    if (!stageEl) return;
    syncPlanAnchorsFromCanvasLayout();
    const r = stageEl.getBoundingClientRect();
    const w = Math.max(200, Math.floor(r.width));
    const h = Math.max(200, Math.floor(r.height));
    canvas.setDimensions({ width: w, height: h });
    layoutFloorImage();
    reflowAnchoredPlacements();
    try {
      regenerateDuctLineNodes();
    } catch (eRdn0) {
      /* ignore */
    }
    stackPlanUiAboveFabric();
    canvas.requestRenderAll();
  }

  /** Meta placement_pivot top = coords guardadas son centro‑superior del chip (rotación estable en Fabric). */
  function equipoLikeRowUsesTopPivot(row) {
    const m = rowMeta(row);
    return String(m.placement_pivot || "").toLowerCase() === "top";
  }

  /**
   * Pasa el pivote de rotación a centro‑superior sin mover la silueta (datos viejos venían con centro).
   */
  function migrarPlanEquipoLikeVisualCenterAPivoteSuperior(g) {
    if (!g || !isPlanEquipoLikeObject(g)) {
      return;
    }
    if (String(g.originY || "").toLowerCase() === "top") {
      return;
    }
    if (typeof g.setCoords === "function") {
      g.setCoords(true);
    }
    let center = null;
    try {
      center = typeof g.getCenterPoint === "function" ? g.getCenterPoint() : null;
    } catch (eC) {
      center = null;
    }
    if (!center && typeof fabric !== "undefined" && fabric.Point) {
      center = new fabric.Point(Number(g.left) || 0, Number(g.top) || 0);
    }
    if (!center) {
      return;
    }
    try {
      g.set({ originX: "center", originY: "top" });
      if (typeof g.setPositionByOrigin === "function") {
        g.setPositionByOrigin(center, "center", "center");
      }
    } catch (eM) {
      try {
        g.set({ originX: "center", originY: "center" });
      } catch (eR) {
        /* ignorar */
      }
      return;
    }
    if (g.setCoords) {
      g.setCoords(true);
    }
  }

  function rowMeta(row) {
    let m = row == null ? null : row.meta;
    if (m == null || m === "") {
      return {};
    }
    if (typeof m === "string") {
      try {
        m = JSON.parse(m);
      } catch (err) {
        return {};
      }
    }
    if (typeof m === "object" && m !== null && !Array.isArray(m)) {
      if (m.plan_anchor != null && typeof m.plan_anchor === "string") {
        try {
          m.plan_anchor = JSON.parse(m.plan_anchor);
        } catch (ePa) {
          /* ignorar */
        }
      }
      return m;
    }
    return {};
  }

  /** pos_x/pos_y desde la API (snake_case u otros alias). */
  function placementRowXY(row) {
    if (!row || typeof row !== "object") {
      return { x: 0, y: 0 };
    }
    const rawX = row.pos_x != null ? row.pos_x : row.posX;
    const rawY = row.pos_y != null ? row.pos_y : row.posY;
    const x = Number(rawX);
    const y = Number(rawY);
    return {
      x: Number.isFinite(x) ? x : 0,
      y: Number.isFinite(y) ? y : 0,
    };
  }

  /** Centro en coords. de imagen natural del plano (px del PNG) + escala relativa a la escala del plano en pantalla. */
  function planAnchorPayloadFromObject(o) {
    const L = getFloorImageLayout();
    if (!L || !o) return null;
    const pose = placementPersistPose(o);
    const sc = metaScaleXYForPersist(o);
    const ix = (pose.pos_x - L.floorLeft) / L.s;
    const iy = (pose.pos_y - L.floorTop) / L.s;
    const sxN = (Number(sc.scaleX) || 1) / L.s;
    const syN = (Number(sc.scaleY) || 1) / L.s;
    if (!Number.isFinite(ix) || !Number.isFinite(iy) || !Number.isFinite(sxN) || !Number.isFinite(syN)) {
      return null;
    }
    return { ix: ix, iy: iy, sx_n: sxN, sy_n: syN };
  }

  /** Lee meta.plan_anchor si existe; si no, pos_x/pos_y como píxeles de lienzo (filas antiguas). */
  function placementXYFromRow(row) {
    const m = rowMeta(row);
    const L = getFloorImageLayout();
    const pa = m.plan_anchor;
    if (L && pa && typeof pa === "object" && Number.isFinite(Number(pa.ix)) && Number.isFinite(Number(pa.iy))) {
      return {
        x: L.floorLeft + Number(pa.ix) * L.s,
        y: L.floorTop + Number(pa.iy) * L.s,
      };
    }
    return placementRowXY(row);
  }

  function placementXYScaleFromRow(row) {
    const m = rowMeta(row);
    const L = getFloorImageLayout();
    const pa = m.plan_anchor;
    if (L && pa && typeof pa === "object" && Number.isFinite(Number(pa.ix)) && Number.isFinite(Number(pa.iy))) {
      const ix = Number(pa.ix);
      const iy = Number(pa.iy);
      const sxN = Number(pa.sx_n) > 0 ? Number(pa.sx_n) : null;
      const syN = Number(pa.sy_n) > 0 ? Number(pa.sy_n) : null;
      const baseSx = Number(m.scaleX) > 0 ? Number(m.scaleX) : 1;
      const baseSy = Number(m.scaleY) > 0 ? Number(m.scaleY) : 1;
      return {
        x: L.floorLeft + ix * L.s,
        y: L.floorTop + iy * L.s,
        scaleX: sxN != null ? sxN * L.s : baseSx,
        scaleY: syN != null ? syN * L.s : baseSy,
      };
    }
    const p = placementRowXY(row);
    return {
      x: p.x,
      y: p.y,
      scaleX: Number(m.scaleX) > 0 ? Number(m.scaleX) : 1,
      scaleY: Number(m.scaleY) > 0 ? Number(m.scaleY) : 1,
    };
  }

  function metaCounts(row) {
    const m = rowMeta(row);
    return {
      c1: Number(m.count1 ?? m.badge_blue ?? 0),
      c2: Number(m.count2 ?? m.badge_gray ?? 0),
    };
  }

  const BOOTSTRAP_ICONS_SVG_BASE = "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/";

  function equipoCatalogRow(equipoId) {
    const list = (cfg.equiposCatalog || [])
      .concat(cfg.repetidoresCatalog || [])
      .concat(cfg.equiposInstalacionCatalog || [])
      .concat(cfg.equiposCctvCatalog || []);
    return list.find(function (r) {
      return Number(r.id) === Number(equipoId);
    });
  }

  function barraCatalogRow(barraId) {
    const list = cfg.barrasCatalog || [];
    return list.find(function (r) {
      return Number(r.id) === Number(barraId);
    });
  }

  function materialDucteriaCatalogRow(ductTypeId) {
    const list = cfg.materialDucteriaCatalog || [];
    return list.find(function (r) {
      return Number(r.id) === Number(ductTypeId);
    });
  }

  /** Raíz absoluta de public/uploads (equivalente a upload_url('uploads') en PHP). */
  function planUploadsRootUrl() {
    const ub = String((cfg && cfg.uploadsBase) || "").replace(/\/+$/, "");
    if (ub) {
      return ub;
    }
    const ab = String((cfg && cfg.assetsBase) || "").replace(/\/+$/, "");
    if (!ab) {
      return "";
    }
    if (/\/public\/uploads$/i.test(ab)) {
      return ab;
    }
    if (/\/public$/i.test(ab)) {
      return ab + "/uploads";
    }
    return ab + "/public/uploads";
  }

  /** Busca ruta uploads/… en catálogos por sufijo de hash (p. ej. rutas corruptas up_*.svg). */
  function findCatalogIconSvgByHashSuffix(suffix) {
    const sfx = String(suffix || "")
      .trim()
      .toLowerCase()
      .replace(/\.svg$/i, "");
    if (!sfx) {
      return "";
    }
    const lists = [
      cfg.equiposCatalog,
      cfg.repetidoresCatalog,
      cfg.equiposCctvCatalog,
      cfg.equiposInstalacionCatalog,
      cfg.materialDucteriaCatalog,
      cfg.barrasCatalog,
    ];
    for (let li = 0; li < lists.length; li++) {
      const list = lists[li] || [];
      for (let ri = 0; ri < list.length; ri++) {
        const raw = String((list[ri] && list[ri].icon_svg) || "").trim();
        if (!raw || raw.indexOf("<svg") !== -1) {
          continue;
        }
        const base = raw.replace(/^\/+/, "").split("/").pop() || raw;
        const hash = base.replace(/\.svg$/i, "").replace(/^(eq|dt|barra|rack)_/i, "");
        if (hash === sfx || hash.endsWith(sfx) || sfx.endsWith(hash)) {
          return raw;
        }
      }
    }
    return "";
  }

  /** Icono SVG del catálogo según ids del objeto en lienzo. */
  function catalogIconSvgForPlanObject(g) {
    if (!g) {
      return "";
    }
    const eqId = Number(g.equipoId || 0);
    if (eqId > 0) {
      const cat = equipoCatalogRow(eqId);
      if (cat && cat.icon_svg) {
        return String(cat.icon_svg).trim();
      }
    }
    const ductId = Number(g.ductTypeId || 0);
    if (ductId > 0) {
      const cat = materialDucteriaCatalogRow(ductId);
      if (cat && cat.icon_svg) {
        return String(cat.icon_svg).trim();
      }
    }
    const barraId = Number(g.barraId || 0);
    if (barraId > 0) {
      const cat = barraCatalogRow(barraId);
      if (cat && cat.icon_svg) {
        return String(cat.icon_svg).trim();
      }
    }
    return "";
  }

  /**
   * Normaliza rutas almacenadas (uploads/…, URL absoluta, rutas corruptas up_*.svg)
   * a la ruta relativa canonical bajo uploads/.
   */
  function normalizeStoredIconSvgPath(raw, g) {
    let p = String(raw || "").trim();
    if (!p || p.indexOf("<svg") !== -1) {
      return "";
    }
    const lower = p.toLowerCase();
    if (lower.indexOf("http://") === 0 || lower.indexOf("https://") === 0) {
      try {
        const u = new URL(p);
        const m = u.pathname.match(/\/uploads\/((?:equipo-icons|duct-type-icons|barra-icons|rack-type-icons)\/[^/?#]+)$/i);
        if (m) {
          return "uploads/" + m[1];
        }
      } catch (eNormUrl) {
        /* ignorar */
      }
      return p;
    }
    p = p.replace(/^\/+/, "");
    if (p.indexOf("public/uploads/") === 0) {
      p = p.slice("public/".length);
    }
    const upShort = p.match(/^up_([a-f0-9]{8,})\.svg$/i);
    if (upShort) {
      const fixed = findCatalogIconSvgByHashSuffix(upShort[1]);
      if (fixed) {
        return fixed;
      }
    }
    if (/^(equipo-icons|duct-type-icons|barra-icons|rack-type-icons)\//i.test(p)) {
      p = "uploads/" + p;
    }
    if (/^uploads\//i.test(p)) {
      return p;
    }
    const fromCat = catalogIconSvgForPlanObject(g);
    return fromCat || p;
  }

  /** URL absoluta para fetch/img de un icono bajo public/uploads. */
  function resolvePlanUploadUrl(storedPath) {
    const p = normalizeStoredIconSvgPath(storedPath, null);
    if (!p) {
      return "";
    }
    const lower = p.toLowerCase();
    if (lower.indexOf("http://") === 0 || lower.indexOf("https://") === 0) {
      return p;
    }
    const root = planUploadsRootUrl();
    if (!root) {
      return p;
    }
    const rel = p.replace(/^\/+/, "").replace(/^uploads\//, "");
    return root + "/" + rel;
  }

  function fetchPlanSvgText(absUrl) {
    const url = String(absUrl || "").trim();
    if (!url) {
      return Promise.reject(new Error("svg url vacía"));
    }
    return fetch(url, { credentials: "same-origin", cache: "no-store" }).then(function (r) {
      return r.ok ? r.text() : Promise.reject(new Error("svg fetch " + r.status));
    });
  }

  function loadEquipoIconSvgOntoGroup(g, iconSvg, loadGen) {
    const isv = normalizeStoredIconSvgPath(iconSvg, g);
    if (!isv || isv.indexOf("<svg") !== -1) {
      return false;
    }
    const abs = resolvePlanUploadUrl(isv);
    if (!abs) {
      return false;
    }

    if (/\.svg(\?|#|$)/i.test(abs)) {
      fetchPlanSvgText(abs)
        .then(function (text) {
          if (g._equipoIconLoadGen !== loadGen) return;
          if (!g.canvas || !isPlanEquipoLikeObject(g)) return;
          const clean = sanitizeClientSvgSnippet(text);
          if (!clean) return;
          if (g._iconSvg !== isv) {
            g._iconSvg = isv;
          }
          loadSvgIconFromClean(clean, "equipo", g, loadGen);
        })
        .catch(function () {
          if (g._equipoIconLoadGen !== loadGen) return;
          const alt = catalogIconSvgForPlanObject(g);
          if (alt && alt !== isv) {
            loadEquipoIconSvgOntoGroup(g, alt, loadGen);
          }
        });
      return true;
    }

    fabric.Image.fromURL(
      abs,
      function (img) {
        if (g._equipoIconLoadGen !== loadGen) return;
        if (!img || !g.canvas || !isPlanEquipoLikeObject(g)) return;
        waitFabricImageDimensions(img, function (ready) {
          if (g._equipoIconLoadGen !== loadGen) return;
          if (ready && g.canvas && isPlanEquipoLikeObject(g)) {
            finalizeEquipoIconOnGroup(g, ready, 28);
          }
        });
      },
      fabricImageFromUrlOpts(abs)
    );
    return true;
  }

  function normalizeBootstrapIconSlug(raw) {
    let s = String(raw || "")
      .trim()
      .toLowerCase();
    if (!s) return "";
    s = s.replace(/\s+/g, "-");
    s = s.replace(/\bbi\s+bi-/g, "bi-");
    s = s.replace(/\bbi\s+/g, "");
    while (s.startsWith("bi-")) {
      s = s.slice(3);
    }
    s = s.replace(/[^a-z0-9-]/g, "");
    return s;
  }

  /** Quita <text>/<tspan> del SVG para que el icono no duplique la etiqueta del chip. */
  function stripSvgTextElements(t) {
    if (!t || t.indexOf("<svg") === -1) return t;
    try {
      if (typeof DOMParser === "undefined" || typeof XMLSerializer === "undefined") {
        return t;
      }
      const doc = new DOMParser().parseFromString(t, "image/svg+xml");
      if (doc.querySelector("parsererror")) {
        return t;
      }
      const root = doc.documentElement;
      if (!root || String(root.tagName || "").toLowerCase() !== "svg") {
        return t;
      }
      root.querySelectorAll("text").forEach(function (el) {
        el.remove();
      });
      root.querySelectorAll("tspan").forEach(function (el) {
        el.remove();
      });
      return new XMLSerializer().serializeToString(root);
    } catch (err) {
      return t;
    }
  }

  function sanitizeClientSvgSnippet(s) {
    let t = String(s || "").trim();
    if (!t || t.indexOf("<svg") === -1) return "";
    t = t.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, "");
    t = t.replace(/\son\w+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, "");
    t = stripSvgTextElements(t);
    if (t.length > 32000) return "";
    return t;
  }

  /** Si hay icono configurado, no mostrar el nombre encima del plano (solo el gráfico). */
  function chipHidesLabelForIcons(iconBootstrap, iconSvg) {
    return String(iconBootstrap || "").trim() !== "" || String(iconSvg || "").trim() !== "";
  }

  /**
   * SVG como <img> sin width/height en px usa viewport por defecto (~300×150).
   * Forzamos px desde viewBox; si no hay viewBox, 512×512 para que el raster no quede vacío.
   */
  function ensureSvgPixelDimensionsForRaster(svg) {
    const t = String(svg || "");
    if (t.indexOf("<svg") === -1) return t;
    function dimOk(val) {
      if (val == null) return false;
      const v = String(val).trim();
      if (v === "" || v.indexOf("%") >= 0) return false;
      return /^[\d.]+(?:px)?$/i.test(v);
    }
    const wm = t.match(/\bwidth\s*=\s*["']([^"']*)["']/i);
    const hm = t.match(/\bheight\s*=\s*["']([^"']*)["']/i);
    if (wm && hm && dimOk(wm[1]) && dimOk(hm[1])) {
      return t;
    }
    const vbm = t.match(/\bviewBox\s*=\s*["']\s*([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s*["']/i);
    let outW = 0;
    let outH = 0;
    if (vbm) {
      outW = parseFloat(vbm[3]);
      outH = parseFloat(vbm[4]);
    }
    if (!(outW > 0) || !(outH > 0)) {
      outW = 512;
      outH = 512;
    }
    return t.replace(/<svg(\s[^>]*)?>/i, function (_, attrs) {
      let a = attrs || "";
      a = a.replace(/\s(width|height)\s*=\s*["'][^"']*["']/gi, "");
      if (a.indexOf("xmlns") === -1) {
        a += ' xmlns="http://www.w3.org/2000/svg"';
      }
      return "<svg" + a + ' width="' + outW + '" height="' + outH + '">';
    });
  }

  /** Resultado de loadSVGFromString: agrupa paths con el viewBox del parser (Fabric 5). */
  function fabricGroupFromSvgParse(objects, options) {
    if (!objects || !objects.length) return null;
    if (typeof fabric.util !== "undefined" && typeof fabric.util.groupSVGElements === "function") {
      return fabric.util.groupSVGElements(objects, options);
    }
    if (objects.length === 1) {
      return objects[0];
    }
    try {
      return new fabric.Group(objects, options || {});
    } catch (err) {
      return null;
    }
  }

  /**
   * SVG sanitizado → primero raster (img+canvas→PNG: fiel al navegador), vector solo si falla.
   * Fabric vector a menudo deja un solo path (“bloque” de color).
   * @param {"equipo"|"barra"} kind
   */
  function loadSvgIconFromClean(clean, kind, g, loadGen) {
    const genProp = kind === "equipo" ? "_equipoIconLoadGen" : "_barraIconLoadGen";
    const scaleW = kind === "equipo" ? 28 : 24;
    const finalize = kind === "equipo" ? finalizeEquipoIconOnGroup : finalizeBarraIconOnGroup;

    function stale() {
      return !g || (g[genProp] || 0) !== loadGen;
    }
    function okTarget() {
      if (stale() || !g.canvas) {
        return false;
      }
      if (kind === "equipo") {
        return isPlanEquipoLikeObject(g);
      }
      return g.customType === "planBarra";
    }

    function finishRaster(rasterImg) {
      if (!okTarget()) return;
      if (!rasterImg) return;
      waitFabricImageDimensions(rasterImg, function (ready) {
        if (!okTarget()) return;
        if (!ready) return;
        finalize(g, ready, scaleW);
      });
    }

    function tryVectorFallback() {
      if (typeof fabric.loadSVGFromString !== "function" || clean.length > 24000) {
        return;
      }
      fabric.loadSVGFromString(clean, function (objects, options) {
        if (!okTarget()) return;
        const icon = fabricGroupFromSvgParse(objects, options);
        if (!icon) {
          return;
        }
        if (kind === "equipo") {
          rasterizeParsedSvgToFlatImageForEquipo(
            icon,
            function (flatImg) {
              if (!okTarget()) return;
              if (flatImg) {
                finalize(g, flatImg, scaleW);
                return;
              }
              finalize(g, icon, scaleW);
            },
            okTarget
          );
          return;
        }
        finalize(g, icon, scaleW);
      });
    }

    /** Segundo intento raster: Fabric pinta el SVG como imagen (una sola capa), sin transforms anidados del parser. */
    function tryFabricImageFromSvgBlob() {
      const prepared = ensureSvgPixelDimensionsForRaster(clean);
      let blobUrl = null;
      try {
        blobUrl = URL.createObjectURL(new Blob([prepared], { type: "image/svg+xml;charset=utf-8" }));
      } catch (errB) {
        tryVectorFallback();
        return;
      }
      fabric.Image.fromURL(
        blobUrl,
        function (img) {
          try {
            if (blobUrl) {
              URL.revokeObjectURL(blobUrl);
            }
          } catch (eRev) {
            /* ignorar */
          }
          blobUrl = null;
          if (!okTarget()) {
            return;
          }
          if (!img) {
            tryVectorFallback();
            return;
          }
          waitFabricImageDimensions(img, function (ready) {
            if (!okTarget()) {
              return;
            }
            if (!ready) {
              tryVectorFallback();
              return;
            }
            finalize(g, ready, scaleW);
          });
        },
        fabricImageFromUrlOpts(blobUrl)
      );
    }

    function tryRasterThenVector() {
      loadSvgAsRasterImage(clean, function (rasterImg) {
        if (!okTarget()) return;
        if (rasterImg) {
          finishRaster(rasterImg);
          return;
        }
        tryFabricImageFromSvgBlob();
      });
    }

    tryRasterThenVector();
  }

  /** Limita el tamaño en pantalla del icono (SVG vector gigante congela el navegador). */
  function clampIconGraphicSize(obj, maxSide) {
    if (!obj || !maxSide) return;
    const sw =
      typeof obj.getScaledWidth === "function" ? obj.getScaledWidth() : (Number(obj.width) || 0) * (Number(obj.scaleX) || 1);
    const sh =
      typeof obj.getScaledHeight === "function"
        ? obj.getScaledHeight()
        : (Number(obj.height) || 0) * (Number(obj.scaleY) || 1);
    if (!(sw > 0) || !(sh > 0)) return;
    const r = Math.max(sw / maxSide, sh / maxSide);
    if (r > 1 && typeof obj.scale === "function") {
      const sx = Number(obj.scaleX) || 1;
      const sy = Number(obj.scaleY) || 1;
      obj.scale(sx / r, sy / r);
    }
  }

  /** No persistir SVG embebido en meta del plano (pesado y redundante con el catálogo por id). */
  function metaIconSvgForPersist(raw) {
    const s = String(raw || "").trim();
    if (s === "") return "";
    if (s.indexOf("<svg") !== -1) return "";
    return s;
  }

  /**
   * Rasteriza SVG: Blob → Image nativo → canvas → PNG → fabric.Image (misma pintura que el navegador).
   * fabric.Image.fromURL(blob svg) recorta o falla con algunos SVG.
   * @param {(img: fabric.Image|null) => void} onDone
   */
  /**
   * fabric.Image.fromURL a veces dispara el callback antes de que el <img> tenga naturalWidth;
   * sin esto img.width queda 0 y nunca se llama finalize (icono invisible).
   */
  function waitFabricImageDimensions(img, onReady) {
    if (!img) {
      onReady(null);
      return;
    }
    let frames = 0;
    const maxFrames = 80;
    function readDims() {
      let w = Number(img.width) || 0;
      let h = Number(img.height) || 0;
      const el = img._element || (typeof img.getElement === "function" ? img.getElement() : null);
      if (el && el.naturalWidth > 0) {
        w = w || el.naturalWidth;
      }
      if (el && el.naturalHeight > 0) {
        h = h || el.naturalHeight;
      }
      return { w: w, h: h, el: el };
    }
    function tick() {
      const d = readDims();
      if (d.w > 0 && d.h > 0) {
        if ((Number(img.width) || 0) < 1 || (Number(img.height) || 0) < 1) {
          if (typeof img.set === "function") {
            img.set({ width: d.w, height: d.h });
          }
        }
        onReady(img);
        return;
      }
      frames += 1;
      if (frames > maxFrames) {
        onReady(null);
        return;
      }
      if (d.el && !d.el.complete && frames === 1) {
        d.el.addEventListener(
          "load",
          function onL() {
            d.el.removeEventListener("load", onL);
            tick();
          },
          { once: true }
        );
        d.el.addEventListener(
          "error",
          function onE() {
            d.el.removeEventListener("error", onE);
            onReady(null);
          },
          { once: true }
        );
        return;
      }
      window.requestAnimationFrame(tick);
    }
    tick();
  }

  function loadSvgAsRasterImage(clean, onDone) {
    const prepared = ensureSvgPixelDimensionsForRaster(clean);
    let blobUrl = null;
    try {
      const blob = new Blob([prepared], { type: "image/svg+xml;charset=utf-8" });
      blobUrl = URL.createObjectURL(blob);
    } catch (err) {
      onDone(null);
      return;
    }
    const maxRasterSide = 384;
    const domImg = new window.Image();
    domImg.onload = function () {
      let w = domImg.naturalWidth || domImg.width;
      let h = domImg.naturalHeight || domImg.height;
      if (!(w > 0) || !(h > 0)) {
        try {
          URL.revokeObjectURL(blobUrl);
        } catch (e0) {
          /* ignore */
        }
        onDone(null);
        return;
      }
      const sc = Math.min(maxRasterSide / w, maxRasterSide / h, 1);
      const cw = Math.max(1, Math.round(w * sc));
      const ch = Math.max(1, Math.round(h * sc));
      let cEl = null;
      try {
        cEl = fabric.util.createCanvasElement();
      } catch (e1) {
        cEl = document.createElement("canvas");
      }
      cEl.width = cw;
      cEl.height = ch;
      const ctx = cEl.getContext("2d");
      if (!ctx) {
        try {
          URL.revokeObjectURL(blobUrl);
        } catch (e2) {
          /* ignore */
        }
        onDone(null);
        return;
      }
      ctx.clearRect(0, 0, cw, ch);
      try {
        ctx.drawImage(domImg, 0, 0, cw, ch);
      } catch (e3) {
        try {
          URL.revokeObjectURL(blobUrl);
        } catch (e4) {
          /* ignore */
        }
        onDone(null);
        return;
      }
      let dataUrl = "";
      try {
        dataUrl = cEl.toDataURL("image/png");
      } catch (e5) {
        try {
          URL.revokeObjectURL(blobUrl);
        } catch (e6) {
          /* ignore */
        }
        onDone(null);
        return;
      }
      try {
        URL.revokeObjectURL(blobUrl);
      } catch (e7) {
        /* ignore */
      }
      blobUrl = null;
      fabric.Image.fromURL(
        dataUrl,
        function (img) {
          waitFabricImageDimensions(img, function (ready) {
            onDone(ready || null);
          });
        },
        {}
      );
    };
    domImg.onerror = function () {
      try {
        if (blobUrl) {
          URL.revokeObjectURL(blobUrl);
        }
      } catch (e8) {
        /* ignore */
      }
      onDone(null);
    };
    domImg.src = blobUrl;
  }

  function removeEquipoFabIcon(g) {
    if (!g || !g._equipoFabIcon) return;
    try {
      g.remove(g._equipoFabIcon);
    } catch (err) {
      /* ignore */
    }
    g._equipoFabIcon = null;
    g._cableadoFabIconStyleSnap = null;
    g._cableadoFabImgFiltersSnap = null;
  }

  function isCableadoFabPaintShape(o) {
    if (!o || !o.type) return false;
    const t = o.type;
    return (
      t === "path" ||
      t === "circle" ||
      t === "rect" ||
      t === "ellipse" ||
      t === "polygon" ||
      t === "polyline" ||
      t === "line"
    );
  }

  function walkCableadoFabSubtree(o, visitor) {
    if (!o) return;
    if (o.type === "group" || o.type === "activeSelection") {
      const objs = typeof o.getObjects === "function" ? o.getObjects() : o._objects || [];
      objs.forEach(function (c) {
        walkCableadoFabSubtree(c, visitor);
      });
      return;
    }
    visitor(o);
  }

  function cableadoFabPaintHasVisibleFill(o) {
    const f = o && o.fill;
    if (f == null || f === "" || f === "transparent") return false;
    if (typeof f === "object") return true;
    return true;
  }

  function cableadoFabPaintHasVisibleStroke(o) {
    const s = o && o.stroke;
    const w = Number(o.strokeWidth) || 0;
    if (!(w > 0)) return false;
    if (s == null || s === "" || s === "transparent") return false;
    if (typeof s === "object") return true;
    return true;
  }

  /** Copia fill/stroke originales de paths del ícono (modo cableado). */
  function collectCableadoFabIconPaintSnapshot(iconRoot) {
    const snap = [];
    walkCableadoFabSubtree(iconRoot, function (o) {
      if (!isCableadoFabPaintShape(o)) return;
      snap.push({ obj: o, fill: o.fill, stroke: o.stroke });
    });
    return snap;
  }

  /**
   * Fabric Group.addWithUpdate() resetea escala/skew/ángulo del grupo (resetObjectTransform).
   * Sin restaurar, se pierde la rotación diseñada y el guardado puede sobreescribir la BD con 0.
   */
  function saveFabricGroupCanvasTransform(g) {
    if (!g) {
      return null;
    }
    if (typeof fabric !== "undefined" && fabric.util && typeof fabric.util.saveObjectTransform === "function") {
      try {
        const s = fabric.util.saveObjectTransform(g);
        /* Fabric a veces omite originX/originY; sin ellos restore tras addWithUpdate rompe pivote (p. ej. top). */
        if (s && typeof s === "object") {
          s.originX = g.originX;
          s.originY = g.originY;
          /* Siempre anclar left/top/angle desde el objeto: saveObjectTransform puede discrepar con grupos originY top. */
          const gl = Number(g.left);
          const gt = Number(g.top);
          const ga = Number(g.angle);
          if (Number.isFinite(gl)) {
            s.left = gl;
          }
          if (Number.isFinite(gt)) {
            s.top = gt;
          }
          if (Number.isFinite(ga)) {
            s.angle = ga;
          }
        }
        return s;
      } catch (eSnap) {
        /* continuar con copia manual */
      }
    }
    return {
      scaleX: g.scaleX,
      scaleY: g.scaleY,
      skewX: g.skewX,
      skewY: g.skewY,
      angle: g.angle,
      left: g.left,
      top: g.top,
      flipX: g.flipX,
      flipY: g.flipY,
      originX: g.originX,
      originY: g.originY,
    };
  }

  function restoreFabricGroupTransformAfterLayout(g, snap) {
    if (!g || !snap || typeof g.set !== "function") {
      return;
    }
    try {
      let lx = snap.left;
      let ty = snap.top;
      if (lx === undefined || lx === null) {
        lx = snap.translateX;
      }
      if (ty === undefined || ty === null) {
        ty = snap.translateY;
      }
      const patch = {
        angle: snap.angle,
        left: lx,
        top: ty,
        scaleX: snap.scaleX,
        scaleY: snap.scaleY,
        skewX: snap.skewX,
        skewY: snap.skewY,
        flipX: snap.flipX,
        flipY: snap.flipY,
      };
      if (snap.originX !== undefined && snap.originX !== null) {
        patch.originX = snap.originX;
      }
      if (snap.originY !== undefined && snap.originY !== null) {
        patch.originY = snap.originY;
      }
      g.set(patch);
      if (g.setCoords) {
        g.setCoords(true);
      }
    } catch (eRest) {
      /* ignorar */
    }
  }

  /**
   * Coloca el icono respecto al rect y la etiqueta (orden de hijos = z-order en Fabric).
   * Por defecto: rect → icono → texto (la etiqueta encima del icono).
   * Equipos (iconOnTop): rect → texto → icono (el SVG encima, no tapado por la etiqueta).
   * No usa insertAt (evita diferencias de firma / minify entre versiones de Fabric).
   */
  function addChipIconBetweenRectAndLabel(g, iconObj, labelObj, iconOnTop) {
    let lbl = labelObj;
    /* null = sin etiqueta en el grupo (solo icono); no usar objs[1] o sería el icono. */
    if (lbl === undefined && typeof g.getObjects === "function") {
      const objs = g.getObjects();
      lbl = objs.length >= 2 ? objs[1] : null;
    }
    const stackIconAbove = !!iconOnTop;
    if (lbl) {
      try {
        g.remove(lbl);
      } catch (err) {
        /* ignore */
      }
    }
    if (stackIconAbove && lbl) {
      try {
        g.add(lbl);
      } catch (errLbl) {
        /* ignore */
      }
    }
    try {
      g.add(iconObj);
    } catch (err2) {
      /* ignore */
    }
    if (!stackIconAbove && lbl) {
      try {
        g.add(lbl);
      } catch (err3) {
        /* ignore */
      }
    }
    if (typeof g.addWithUpdate === "function") {
      g.addWithUpdate();
    }
  }

  function applyCableadoDoneVisualToGroup(g) {
    if (!g || !cableadoStudio) return;
    const on = !!g.cableadoDone;
    g.set({ stroke: "transparent", strokeWidth: 0 });
    const icon =
      g.customType === "planBarra" ? g._barraFabIcon : g._equipoFabIcon;
    if (!icon || typeof icon.set !== "function") {
      if (g.setCoords) {
        g.setCoords(true);
      }
      return;
    }
    if (icon.type === "image") {
      const Blend = fabric.Image && fabric.Image.filters && fabric.Image.filters.BlendColor;
      if (!Blend) {
        if (g.setCoords) {
          g.setCoords(true);
        }
        return;
      }
      const baseSnap = g._cableadoFabImgFiltersSnap;
      const base = Array.isArray(baseSnap) ? baseSnap.slice() : [];
      if (on) {
        base.push(
          new Blend({
            color: "#000000",
            mode: "multiply",
            alpha: 1,
          })
        );
      }
      icon.filters = base;
      try {
        if (typeof icon.applyFilters === "function") {
          icon.applyFilters();
        }
      } catch (eImgF) {
        /* ignore */
      }
      if (g.canvas && typeof g.canvas.requestRenderAll === "function") {
        g.canvas.requestRenderAll();
      }
      if (g.setCoords) {
        g.setCoords(true);
      }
      return;
    }
    const snap = g._cableadoFabIconStyleSnap;
    if (!snap || !snap.length) {
      if (g.setCoords) {
        g.setCoords(true);
      }
      return;
    }
    if (on) {
      snap.forEach(function (row) {
        if (!row || !row.obj) return;
        const o = row.obj;
        const vf = cableadoFabPaintHasVisibleFill(o);
        const vs = cableadoFabPaintHasVisibleStroke(o);
        const upd = {};
        if (vf) {
          upd.fill = "#000000";
        }
        if (vs) {
          upd.stroke = "#000000";
        }
        if (!vf && !vs) {
          upd.fill = "#000000";
        }
        try {
          o.set(upd);
        } catch (eOn) {
          /* ignore */
        }
      });
    } else {
      snap.forEach(function (row) {
        if (!row || !row.obj) return;
        try {
          row.obj.set({ fill: row.fill, stroke: row.stroke });
        } catch (eOff) {
          /* ignore */
        }
      });
    }
    if (typeof g.addWithUpdate === "function") {
      try {
        g.addWithUpdate();
      } catch (eGrp) {
        /* ignore */
      }
    }
    if (g.setCoords) {
      g.setCoords(true);
    }
  }

  function resolveCableadoClickGroupFromTarget(t) {
    let cur = t;
    while (cur) {
      if (cur.customType === "planEquipo") {
        return cur;
      }
      if (cur.customType === "planEquipoInstalacion") {
        return cur.isCctvPlacement ? cur : null;
      }
      cur = cur.group;
    }
    return null;
  }

  function resolveCableadoBarraFromTarget(t) {
    let cur = t;
    while (cur) {
      if (cur.customType === "planBarra" || cur.customType === "planBarraForma") {
        return cur;
      }
      cur = cur.group;
    }
    return null;
  }

  function applyBarraCableadoChipVisual(g) {
    if (!g || g.customType !== "planBarra") {
      return;
    }
    const done = cableadoStudio && !!g.cableadoDone;
    if (g._barraRect) {
      try {
        g._barraRect.set({
          fill: done ? "#0f172a" : "transparent",
          stroke: done ? "#000000" : "transparent",
          strokeWidth: done ? 2 : 0,
        });
      } catch (eR) {
        /* ignore */
      }
    }
    if (g._barraTxt) {
      try {
        g._barraTxt.set({ fill: done ? "#f8fafc" : "#f8fafc" });
      } catch (eT) {
        /* ignore */
      }
    }
  }

  /** Cableado: mismo gesto que equipos POS/CCTV — toque alterna listo (ícono/trazo negro). */
  function handleCableadoBarraToggleClick(o) {
    if (!o || (o.customType !== "planBarra" && o.customType !== "planBarraForma")) {
      return;
    }
    o.cableadoDone = !o.cableadoDone;
    setCableadoDoneAttributionOnGroup(o, o.cableadoDone);
    if (o.customType === "planBarra") {
      refreshBarraVisual(o);
      applyBarraCableadoChipVisual(o);
      applyCableadoDoneVisualToGroup(o);
    } else {
      refreshBarraFormaStrokeColor(o);
    }
    bumpPlacementLocalMutation();
    schedulePlacementsSave();
    if (o.cableadoDone) {
      const who = String(o.cableadoDoneByName || o.cableadoDoneByUsername || "").trim();
      setStatus(who ? "Cableado listo (negro). Marcado por: " + who + "." : "Cableado listo: ícono en negro.");
    } else {
      setStatus("Pendiente de cableado.");
    }
  }

  function applyBarraNodosOnlyLocks(o) {
    if (!o || (o.customType !== "planBarra" && o.customType !== "planBarraForma")) {
      return;
    }
    if (!(inventoryMode || ductStudio) || barrasMode) {
      return;
    }
    o.set({
      lockMovementX: true,
      lockMovementY: true,
      lockRotation: true,
      lockScalingX: true,
      lockScalingY: true,
      lockSkewingX: true,
      lockSkewingY: true,
      hasControls: false,
      hasBorders: false,
    });
    try {
      if (typeof o.setControlsVisibility === "function") {
        o.setControlsVisibility({
          mt: false,
          mb: false,
          ml: false,
          mr: false,
          bl: false,
          br: false,
          tl: false,
          tr: false,
          mtr: false,
        });
      }
    } catch (eVis) {
      /* ignore */
    }
  }

  function setCableadoDoneAttributionOnGroup(g, done) {
    if (
      !g ||
      (g.customType !== "planEquipo" &&
        g.customType !== "planEquipoInstalacion" &&
        g.customType !== "planBarra" &&
        g.customType !== "planBarraForma")
    ) {
      return;
    }
    if (done) {
      const uid = Number(cfg && cfg.currentUserId) || 0;
      const nm = String((cfg && cfg.currentUserName) || "").trim();
      const un = String((cfg && cfg.currentUserUsername) || "").trim();
      g.cableadoDoneById = uid > 0 ? uid : null;
      g.cableadoDoneByName = nm || un || "";
      g.cableadoDoneByUsername = un;
      g.cableadoDoneAt = new Date().toISOString();
    } else {
      g.cableadoDoneById = null;
      g.cableadoDoneByName = "";
      g.cableadoDoneByUsername = "";
      g.cableadoDoneAt = "";
    }
  }

  function appendCableadoDoneMetaTo(meta, o) {
    meta.cableado_done = o.cableadoDone ? 1 : 0;
    if (!o.cableadoDone) {
      return;
    }
    if (o.cableadoDoneById != null && Number(o.cableadoDoneById) > 0) {
      meta.cableado_done_by_id = Number(o.cableadoDoneById);
    }
    const dn = String(o.cableadoDoneByName || "").trim();
    if (dn) {
      meta.cableado_done_by_name = dn;
    }
    const du = String(o.cableadoDoneByUsername || "").trim();
    if (du) {
      meta.cableado_done_by_username = du;
    }
    const da = String(o.cableadoDoneAt || "").trim();
    if (da) {
      meta.cableado_done_at = da;
    }
  }

  function hydrateCableadoDoneFromMeta(o, m) {
    if (!o || !m) {
      return;
    }
    o.cableadoDoneById = null;
    o.cableadoDoneByName = "";
    o.cableadoDoneByUsername = "";
    o.cableadoDoneAt = "";
    const cd = m.cableado_done;
    o.cableadoDone = cd === 1 || cd === true || cd === "1" || Number(cd) === 1;
    if (o.cableadoDone) {
      const bid = m.cableado_done_by_id;
      if (bid != null && Number(bid) > 0) {
        o.cableadoDoneById = Number(bid);
      }
      o.cableadoDoneByName = String(m.cableado_done_by_name || "").trim();
      o.cableadoDoneByUsername = String(m.cableado_done_by_username || "").trim();
      o.cableadoDoneAt = String(m.cableado_done_at || "").trim();
    }
  }

  /**
   * SVG vector: Fabric puede dejar ángulo/skew/flip en paths o grupos internos; la rotación debe ser solo la del chip.
   * Si no, el pivote y la caja de selección no coinciden con el dibujo (sobre todo con originY top en el grupo raíz).
   */
  function flattenEquipoFabIconLocalTransform(iconRoot) {
    if (!iconRoot) {
      return;
    }
    function visit(o) {
      if (!o) {
        return;
      }
      if (typeof o.getObjects === "function") {
        const kids = o.getObjects() || [];
        for (let i = 0; i < kids.length; i++) {
          visit(kids[i]);
        }
      }
      try {
        const sx = Number(o.scaleX) || 1;
        const sy = Number(o.scaleY) || 1;
        o.set({
          angle: 0,
          skewX: 0,
          skewY: 0,
          flipX: false,
          flipY: false,
          scaleX: Math.abs(sx),
          scaleY: Math.abs(sy),
        });
      } catch (eV) {
        /* ignorar */
      }
    }
    visit(iconRoot);
    try {
      if (typeof iconRoot.setCoords === "function") {
        iconRoot.setCoords(true);
      }
    } catch (eC) {
      /* ignorar */
    }
  }

  /**
   * Equipo: el parser SVG de Fabric a veces deja matrices en hijos; al girar el chip el pivote no coincide.
   * Rasterizar el vector parseado en PNG (StaticCanvas) deja un solo fabric.Image alineado con el grupo.
   */
  function rasterizeParsedSvgToFlatImageForEquipo(sourceRoot, onDone, staleFn) {
    if (!sourceRoot || typeof onDone !== "function") {
      onDone(null);
      return;
    }
    if (typeof fabric === "undefined" || typeof fabric.StaticCanvas !== "function") {
      onDone(null);
      return;
    }
    function fail() {
      onDone(null);
    }
    try {
      if (typeof sourceRoot.clone !== "function") {
        fail();
        return;
      }
      sourceRoot.clone(function (cloned) {
        if (staleFn && staleFn()) {
          fail();
          return;
        }
        if (!cloned) {
          fail();
          return;
        }
        try {
          flattenEquipoFabIconLocalTransform(cloned);
          try {
            cloned.set({ objectCaching: false });
          } catch (eOc) {
            /* ignorar */
          }
          if (cloned.setCoords) {
            cloned.setCoords(true);
          }
          const br =
            typeof cloned.getBoundingRect === "function"
              ? cloned.getBoundingRect(true)
              : { width: 0, height: 0 };
          const bw0 = Number(br.width) || 0;
          const bh0 = Number(br.height) || 0;
          if (!(bw0 > 0) || !(bh0 > 0)) {
            fail();
            return;
          }
          const pad = 8;
          let bw = Math.ceil(Math.max(24, bw0 + pad * 2));
          let bh = Math.ceil(Math.max(24, bh0 + pad * 2));
          const cap = 384;
          if (bw > cap) {
            const r = cap / bw;
            bw = cap;
            bh = Math.max(24, Math.round(bh * r));
          }
          if (bh > cap) {
            const r = cap / bh;
            bh = cap;
            bw = Math.max(24, Math.round(bw * r));
          }
          let el = null;
          try {
            el =
              typeof fabric.util !== "undefined" && typeof fabric.util.createCanvasElement === "function"
                ? fabric.util.createCanvasElement()
                : document.createElement("canvas");
          } catch (eEl) {
            fail();
            return;
          }
          el.width = bw;
          el.height = bh;
          let tmp = null;
          try {
            tmp = new fabric.StaticCanvas(el, { width: bw, height: bh });
          } catch (eTmp) {
            fail();
            return;
          }
          cloned.set({ left: bw / 2, top: bh / 2, originX: "center", originY: "center" });
          tmp.add(cloned);
          tmp.renderAll();
          let url = "";
          try {
            const lower = tmp.lowerCanvasEl || (tmp.getElement && tmp.getElement());
            url = lower && typeof lower.toDataURL === "function" ? lower.toDataURL("image/png") : "";
          } catch (eUrl) {
            url = "";
          }
          try {
            if (tmp && typeof tmp.dispose === "function") {
              tmp.dispose();
            }
          } catch (eDisp) {
            /* ignorar */
          }
          if (!url) {
            fail();
            return;
          }
          fabric.Image.fromURL(
            url,
            function (img) {
              if (staleFn && staleFn()) {
                fail();
                return;
              }
              onDone(img || null);
            },
            {}
          );
        } catch (eIn) {
          fail();
        }
      });
    } catch (eOut) {
      fail();
    }
  }

  function finalizeEquipoIconOnGroup(g, obj, scaleW) {
    if (!g || !obj || !isPlanEquipoLikeObject(g)) return;
    placementSilentFabricUpdates++;
    try {
    const keepLayout = saveFabricGroupCanvasTransform(g);
    removeEquipoFabIcon(g);
    if (!g._equipoTxt && g._equipoRect) {
      try {
        g.remove(g._equipoRect);
      } catch (e0) {
        /* ignore */
      }
      g._equipoRect = null;
    }
    if (scaleW && typeof obj.scaleToWidth === "function") {
      obj.scaleToWidth(scaleW);
    }
    clampIconGraphicSize(obj, 44);
    const iconOnly = !g._equipoTxt;
    obj.set({
      originX: "center",
      originY: "center",
      left: iconOnly ? 0 : -14,
      top: iconOnly ? 0 : -2,
      selectable: false,
      evented: false,
      objectCaching: false,
    });
    if (obj.type !== "image") {
      flattenEquipoFabIconLocalTransform(obj);
    } else {
      try {
        obj.set({ angle: 0, skewX: 0, skewY: 0, flipX: false, flipY: false });
      } catch (eImgFlat) {
        /* ignorar */
      }
    }
    g._equipoFabIcon = obj;
    if (g._equipoTxt) {
      addChipIconBetweenRectAndLabel(g, obj, g._equipoTxt, true);
    } else {
      try {
        g.add(obj);
      } catch (e1) {
        /* ignore */
      }
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
      removeChipPlaceholderFromGroup(g);
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
    }
    let keptAngle = NaN;
    if (keepLayout && typeof keepLayout.angle === "number" && Number.isFinite(keepLayout.angle)) {
      keptAngle = keepLayout.angle;
    }
    restoreFabricGroupTransformAfterLayout(g, keepLayout);
    if (Number.isFinite(keptAngle)) {
      const cur = Number(g.angle);
      if (!Number.isFinite(cur) || Math.abs(cur - keptAngle) > 0.25) {
        g.set({ angle: keptAngle });
        if (g.setCoords) {
          g.setCoords(true);
        }
      }
    }
    if (g._legacyPlacementPivotCenter) {
      migrarPlanEquipoLikeVisualCenterAPivoteSuperior(g);
      g._legacyPlacementPivotCenter = false;
    }
    if (cableadoStudio) {
      if (g._equipoFabIcon) {
        const ic = g._equipoFabIcon;
        if (ic.type === "image") {
          g._cableadoFabImgFiltersSnap = (ic.filters || []).slice();
          g._cableadoFabIconStyleSnap = null;
        } else {
          g._cableadoFabIconStyleSnap = collectCableadoFabIconPaintSnapshot(ic);
          g._cableadoFabImgFiltersSnap = null;
        }
      } else {
        g._cableadoFabIconStyleSnap = null;
        g._cableadoFabImgFiltersSnap = null;
      }
      applyCableadoDoneVisualToGroup(g);
    }
    canvas.requestRenderAll();
    /* Solo piezas nuevas (sin id en BD): hidratar desde servidor no debe disparar POST y pisar rotación. */
    if (g._placementHydratedFromDb) {
      return;
    }
    /* Dejar que Fabric termine el layout antes de serializar (evita guardar angle 0 tras SVG async). */
    if (typeof window.requestAnimationFrame === "function") {
      window.requestAnimationFrame(function () {
        if (!g || !g.canvas) {
          return;
        }
        if (g.setCoords) {
          g.setCoords(true);
        }
        canvas.requestRenderAll();
        schedulePlacementsSave();
      });
    } else {
      schedulePlacementsSave();
    }
    } finally {
      placementSilentFabricUpdates--;
    }
  }

  function attachEquipoIconGraphic(g, iconBootstrap, iconSvg) {
    if (!g || !isPlanEquipoLikeObject(g)) return;
    g._equipoIconLoadGen = (g._equipoIconLoadGen || 0) + 1;
    const loadGen = g._equipoIconLoadGen;
    const rawSvg = String(iconSvg || "").trim();
    const ib = String(iconBootstrap || "").trim();
    removeEquipoFabIcon(g);

    if (rawSvg.indexOf("<svg") !== -1) {
      const cleanInline = sanitizeClientSvgSnippet(rawSvg);
      if (cleanInline) {
        loadSvgIconFromClean(cleanInline, "equipo", g, loadGen);
        return;
      }
    }

    let isv = normalizeStoredIconSvgPath(rawSvg, g);
    if (!isv) {
      isv = catalogIconSvgForPlanObject(g);
    }

    if (isv && loadEquipoIconSvgOntoGroup(g, isv, loadGen)) {
      return;
    }

    if (ib) {
      const slug = normalizeBootstrapIconSlug(ib);
      if (!slug) return;
      const url = BOOTSTRAP_ICONS_SVG_BASE + slug + ".svg";
      fabric.Image.fromURL(
        url,
        function (img) {
          if (g._equipoIconLoadGen !== loadGen) return;
          if (!img || !g.canvas || !isPlanEquipoLikeObject(g)) return;
          waitFabricImageDimensions(img, function (ready) {
            if (g._equipoIconLoadGen !== loadGen) return;
            if (!ready || !g.canvas || !isPlanEquipoLikeObject(g)) return;
            finalizeEquipoIconOnGroup(g, ready, 26);
          });
        },
        fabricImageFromUrlOpts(url)
      );
    }
  }

  function removeBarraFabIcon(g) {
    if (!g || !g._barraFabIcon) return;
    try {
      g.remove(g._barraFabIcon);
    } catch (err) {
      /* ignore */
    }
    g._barraFabIcon = null;
  }

  function finalizeBarraIconOnGroup(g, obj, scaleW) {
    if (!g || !obj || g.customType !== "planBarra") return;
    placementSilentFabricUpdates++;
    try {
    const keepLayoutBr = saveFabricGroupCanvasTransform(g);
    removeBarraFabIcon(g);
    if (!g._barraTxt && g._barraRect) {
      try {
        g.remove(g._barraRect);
      } catch (e0) {
        /* ignore */
      }
      g._barraRect = null;
    }
    if (scaleW && typeof obj.scaleToWidth === "function") {
      obj.scaleToWidth(scaleW);
    }
    clampIconGraphicSize(obj, 44);
    const iconOnly = !g._barraTxt;
    obj.set({
      originX: "center",
      originY: "center",
      left: iconOnly ? 0 : -50,
      top: 0,
      selectable: false,
      evented: false,
      objectCaching: false,
    });
    g._barraFabIcon = obj;
    if (g._barraTxt) {
      addChipIconBetweenRectAndLabel(g, obj, g._barraTxt);
    } else {
      try {
        g.add(obj);
      } catch (e1) {
        /* ignore */
      }
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
      removeChipPlaceholderFromGroup(g);
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
    }
    restoreFabricGroupTransformAfterLayout(g, keepLayoutBr);
    if (cableadoStudio) {
      if (g._barraFabIcon) {
        const ic = g._barraFabIcon;
        if (ic.type === "image") {
          g._cableadoFabImgFiltersSnap = (ic.filters || []).slice();
          g._cableadoFabIconStyleSnap = null;
        } else {
          g._cableadoFabIconStyleSnap = collectCableadoFabIconPaintSnapshot(ic);
          g._cableadoFabImgFiltersSnap = null;
        }
      } else {
        g._cableadoFabIconStyleSnap = null;
        g._cableadoFabImgFiltersSnap = null;
      }
      applyCableadoDoneVisualToGroup(g);
    }
    canvas.requestRenderAll();
    schedulePlacementsSave();
    } finally {
      placementSilentFabricUpdates--;
    }
  }

  /** Color del catálogo (#RRGGBB); fallback pizarra Obra. */
  function normalizeBarraColor(hex) {
    const s = String(hex || "").trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(s)) {
      return s.toLowerCase();
    }
    return "#475569";
  }

  /** Vista previa en el plano: cuadrado de color (sin SVG). */
  function finalizeBarraSwatchOnGroup(g, fillHex) {
    if (!g || g.customType !== "planBarra") {
      return;
    }
    const fill = normalizeBarraColor(fillHex);
    const keepLayoutBr = saveFabricGroupCanvasTransform(g);
    removeBarraFabIcon(g);
    if (!g._barraTxt && g._barraRect) {
      try {
        g.remove(g._barraRect);
      } catch (e0) {
        /* ignore */
      }
      g._barraRect = null;
    }
    const sz = 24;
    const rect = new fabric.Rect({
      width: sz,
      height: sz,
      rx: 5,
      ry: 5,
      fill: fill,
      stroke: "rgba(15,23,42,0.35)",
      strokeWidth: 1,
      originX: "center",
      originY: "center",
      left: g._barraTxt ? -50 : 0,
      top: 0,
      selectable: false,
      evented: false,
      objectCaching: false,
    });
    g._barraFabIcon = rect;
    if (g._barraTxt) {
      addChipIconBetweenRectAndLabel(g, rect, g._barraTxt);
    } else {
      try {
        g.add(rect);
      } catch (e1) {
        /* ignore */
      }
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
      removeChipPlaceholderFromGroup(g);
      if (typeof g.addWithUpdate === "function") {
        g.addWithUpdate();
      }
    }
    restoreFabricGroupTransformAfterLayout(g, keepLayoutBr);
    if (cableadoStudio) {
      if (g._barraFabIcon) {
        const ic = g._barraFabIcon;
        if (ic.type === "image") {
          g._cableadoFabImgFiltersSnap = (ic.filters || []).slice();
          g._cableadoFabIconStyleSnap = null;
        } else {
          g._cableadoFabIconStyleSnap = collectCableadoFabIconPaintSnapshot(ic);
          g._cableadoFabImgFiltersSnap = null;
        }
      } else {
        g._cableadoFabIconStyleSnap = null;
        g._cableadoFabImgFiltersSnap = null;
      }
      applyCableadoDoneVisualToGroup(g);
    }
    canvas.requestRenderAll();
    schedulePlacementsSave();
  }

  /** Icono de barra = muestra de color (catálogo ya no usa SVG). */
  function attachBarraIconGraphic(g, iconBootstrap, iconSvg, colorFallback) {
    if (!g || g.customType !== "planBarra") {
      return;
    }
    void iconBootstrap;
    void iconSvg;
    const fill = normalizeBarraColor(colorFallback);
    g.barraColor = fill;
    removeBarraFabIcon(g);
    finalizeBarraSwatchOnGroup(g, fill);
  }

  /** Fabric 5 puede fallar con Group([]); el icono se añade después de forma async. */
  function ensureChipGroupHasChildObjects(chipObjects) {
    if (chipObjects.length > 0) {
      return;
    }
    const ph = new fabric.Rect({
      left: -1,
      top: -1,
      width: 2,
      height: 2,
      fill: "rgba(0,0,0,0.02)",
      strokeWidth: 0,
      selectable: false,
      evented: false,
    });
    ph._chipPlaceholder = true;
    chipObjects.push(ph);
  }

  /** Quita el rect mínimo del grupo vacío para que el bbox / nodos sigan solo al icono SVG. */
  function removeChipPlaceholderFromGroup(g) {
    if (!g || typeof g.getObjects !== "function") {
      return;
    }
    g.getObjects().slice().forEach(function (o) {
      if (o && o._chipPlaceholder) {
        try {
          g.remove(o);
        } catch (ePh) {
          /* ignore */
        }
      }
    });
  }

  function equipoGroupFromRow(row) {
    const m = rowMeta(row);
    const equipoId = Number(m.equipo_id ?? row.equipo_id ?? 0);
    const equipoName = String(m.equipo_name ?? row.equipo_name ?? "");
    const title = String(row.label || equipoName || "Equipo");
    let iconBootstrap = String(m.equipo_icon_bootstrap ?? "").trim();
    let iconSvg = String(m.equipo_icon_svg ?? "").trim();
    if (!iconBootstrap && !iconSvg && equipoId) {
      const cat = equipoCatalogRow(equipoId);
      if (cat) {
        iconBootstrap = String(cat.icon_bootstrap || "").trim();
        iconSvg = String(cat.icon_svg || "").trim();
      }
    }
    const rawRep = m.equipo_is_repetidor;
    const isRepeaterPlacement =
      rawRep === 1 || rawRep === true || rawRep === "1" || Number(rawRep) === 1;
    let visLayer = isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible;
    const cableadoEqClick =
      cableadoStudio && visLayer && !planEditorReadOnly && !planCableadoVisorReadOnly;
    let eqInteractive =
      (((!ductStudio && !cableadoStudio && visLayer) || cableadoEqClick) && !planEditorReadOnly);
    if (barrasMode) {
      eqInteractive = false;
    }
    const hideLbl = chipHidesLabelForIcons(iconBootstrap, iconSvg);
    const w = 56;
    const h = 36;
    let rect = null;
    let txt = null;
    const chipObjects = [];
    if (!hideLbl) {
      rect = new fabric.Rect({
        left: -w / 2,
        top: -h / 2,
        width: w,
        height: h,
        rx: 6,
        ry: 6,
        fill: "transparent",
        stroke: "transparent",
        strokeWidth: 0,
        selectable: false,
        evented: false,
      });
      txt = new fabric.Text(title.slice(0, 36), {
        left: 0,
        top: 0,
        originX: "center",
        originY: "center",
        fontSize: 10,
        fill: "#f8fafc",
        fontFamily: "system-ui,-apple-system,sans-serif",
        fontWeight: "600",
        selectable: false,
        evented: false,
        shadow: new fabric.Shadow({
          color: "rgba(0,0,0,0.75)",
          blur: 4,
          offsetX: 0,
          offsetY: 1,
        }),
      });
      chipObjects.push(rect, txt);
    }
    ensureChipGroupHasChildObjects(chipObjects);
    const geomEq = placementXYScaleFromRow(row);
    const topPivotEq = equipoLikeRowUsesTopPivot(row);
    const g = new fabric.Group(chipObjects, {
      left: geomEq.x,
      top: geomEq.y,
      angle: Number(row.rotation) || 0,
      scaleX: geomEq.scaleX,
      scaleY: geomEq.scaleY,
      originX: "center",
      originY: topPivotEq ? "top" : "center",
      subTargetCheck: false,
      lockRotation: false,
      lockScalingX: false,
      lockScalingY: false,
      lockUniScaling: false,
      hasRotatingPoint: false,
      visible: visLayer,
      evented: eqInteractive,
      selectable: eqInteractive,
      objectCaching: false,
    });
    g._legacyPlacementPivotCenter = !topPivotEq;
    g.customType = "planEquipo";
    g.item_type = "equipo";
    g.isRepeaterPlacement = !!isRepeaterPlacement;
    g.label = title;
    g.equipoId = equipoId;
    g.equipoName = equipoName || title;
    g.equipoAlias = String(m.equipo_alias ?? m.equipoAlias ?? "").trim();
    g.equipoSerial = String(m.equipo_numero_serie ?? m.equipoSerial ?? "").trim();
    g.placementId = row.id;
    {
      const __hydrId = row.id != null ? Number(row.id) : NaN;
      g._placementHydratedFromDb = Number.isFinite(__hydrId) && __hydrId > 0;
    }
    g._equipoTxt = txt;
    g._equipoRect = rect;
    g._iconBootstrap = iconBootstrap;
    g._iconSvg = iconSvg;
    g.cableadoDoneById = null;
    g.cableadoDoneByName = "";
    g.cableadoDoneByUsername = "";
    g.cableadoDoneAt = "";
    const cdEq = m.cableado_done;
    g.cableadoDone = cdEq === 1 || cdEq === true || cdEq === "1" || Number(cdEq) === 1;
    if (g.cableadoDone) {
      const bid = m.cableado_done_by_id;
      if (bid != null && Number(bid) > 0) {
        g.cableadoDoneById = Number(bid);
      }
      g.cableadoDoneByName = String(m.cableado_done_by_name || "").trim();
      g.cableadoDoneByUsername = String(m.cableado_done_by_username || "").trim();
      g.cableadoDoneAt = String(m.cableado_done_at || "").trim();
    }
    if (m.plan_anchor && typeof m.plan_anchor === "object" && Number.isFinite(Number(m.plan_anchor.ix))) {
      g._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
    attachEquipoIconGraphic(g, iconBootstrap, iconSvg);
    if (cableadoStudio) {
      applyCableadoDoneVisualToGroup(g);
    }
    return g;
  }

  function equipoInstalacionGroupFromRow(row) {
    const m = rowMeta(row);
    const equipoId = Number(m.equipo_id ?? row.equipo_id ?? 0);
    const equipoName = String(m.equipo_name ?? row.equipo_name ?? "");
    const title = String(row.label || equipoName || "Equipo");
    let iconBootstrap = String(m.equipo_icon_bootstrap ?? "").trim();
    let iconSvg = String(m.equipo_icon_svg ?? "").trim();
    if (!iconBootstrap && !iconSvg && equipoId) {
      const cat = equipoCatalogRow(equipoId);
      if (cat) {
        iconBootstrap = String(cat.icon_bootstrap || "").trim();
        iconSvg = String(cat.icon_svg || "").trim();
      }
    }
    const hideLbl = chipHidesLabelForIcons(iconBootstrap, iconSvg);
    const w = 56;
    const h = 36;
    let rect = null;
    let txt = null;
    const chipObjects = [];
    if (!hideLbl) {
      rect = new fabric.Rect({
        left: -w / 2,
        top: -h / 2,
        width: w,
        height: h,
        rx: 6,
        ry: 6,
        fill: "transparent",
        stroke: "transparent",
        strokeWidth: 0,
        selectable: false,
        evented: false,
      });
      txt = new fabric.Text(title.slice(0, 36), {
        left: 0,
        top: 0,
        originX: "center",
        originY: "center",
        fontSize: 10,
        fill: "#f8fafc",
        fontFamily: "system-ui,-apple-system,sans-serif",
        fontWeight: "600",
        selectable: false,
        evented: false,
        shadow: new fabric.Shadow({
          color: "rgba(0,0,0,0.75)",
          blur: 4,
          offsetX: 0,
          offsetY: 1,
        }),
      });
      chipObjects.push(rect, txt);
    }
    ensureChipGroupHasChildObjects(chipObjects);
    const geomEq = placementXYScaleFromRow(row);
    const isCctvPlacement = Number(m.equipo_is_cctv) === 1;
    let layerVis = isCctvPlacement ? planEquipoCctvLayerVisible : planEquipoInstalacionLayerVisible;
    const instCableadoClick =
      cableadoStudio && isCctvPlacement && layerVis && !planEditorReadOnly && !planCableadoVisorReadOnly;
    let instEvSel = cableadoStudio ? instCableadoClick : true;
    if (planEditorReadOnly || planCableadoVisorReadOnly) {
      instEvSel = false;
    }
    if (barrasMode) {
      instEvSel = false;
    }
    const topPivotInst = equipoLikeRowUsesTopPivot(row);
    const g = new fabric.Group(chipObjects, {
      left: geomEq.x,
      top: geomEq.y,
      angle: Number(row.rotation) || 0,
      scaleX: geomEq.scaleX,
      scaleY: geomEq.scaleY,
      originX: "center",
      originY: topPivotInst ? "top" : "center",
      subTargetCheck: false,
      lockRotation: false,
      lockScalingX: false,
      lockScalingY: false,
      lockUniScaling: false,
      hasRotatingPoint: false,
      visible: layerVis,
      evented: instEvSel,
      selectable: instEvSel,
      objectCaching: false,
    });
    g._legacyPlacementPivotCenter = !topPivotInst;
    g.customType = "planEquipoInstalacion";
    g.item_type = "equipo_instalacion";
    g.isRepeaterPlacement = false;
    g.isCctvPlacement = isCctvPlacement;
    g.label = title;
    g.equipoId = equipoId;
    g.equipoName = equipoName || title;
    g.equipoAlias = String(m.equipo_alias ?? m.equipoAlias ?? "").trim();
    g.equipoSerial = String(m.equipo_numero_serie ?? m.equipoSerial ?? "").trim();
    g.placementId = row.id;
    {
      const __hydrId = row.id != null ? Number(row.id) : NaN;
      g._placementHydratedFromDb = Number.isFinite(__hydrId) && __hydrId > 0;
    }
    g._equipoTxt = txt;
    g._equipoRect = rect;
    g._iconBootstrap = iconBootstrap;
    g._iconSvg = iconSvg;
    g.cableadoDoneById = null;
    g.cableadoDoneByName = "";
    g.cableadoDoneByUsername = "";
    g.cableadoDoneAt = "";
    const cdIn = m.cableado_done;
    g.cableadoDone = cdIn === 1 || cdIn === true || cdIn === "1" || Number(cdIn) === 1;
    if (g.cableadoDone && isCctvPlacement) {
      const bidI = m.cableado_done_by_id;
      if (bidI != null && Number(bidI) > 0) {
        g.cableadoDoneById = Number(bidI);
      }
      g.cableadoDoneByName = String(m.cableado_done_by_name || "").trim();
      g.cableadoDoneByUsername = String(m.cableado_done_by_username || "").trim();
      g.cableadoDoneAt = String(m.cableado_done_at || "").trim();
    }
    if (m.plan_anchor && typeof m.plan_anchor === "object" && Number.isFinite(Number(m.plan_anchor.ix))) {
      g._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
    attachEquipoIconGraphic(g, iconBootstrap, iconSvg);
    if (cableadoStudio && isCctvPlacement) {
      applyCableadoDoneVisualToGroup(g);
    }
    return g;
  }

  function materialDucteriaGroupFromRow(row) {
    const m = rowMeta(row);
    const ductTypeId = Number(m.duct_type_id ?? row.duct_type_id ?? 0);
    const ductTypeName = String(m.duct_type_name ?? row.duct_type_name ?? "");
    const title = String(row.label || ductTypeName || "Material");
    let iconBootstrap = "";
    let iconSvg = String(m.duct_type_icon_svg ?? "").trim();
    let ductColor = String(m.duct_type_color ?? "").trim();
    if (!iconSvg && ductTypeId) {
      const cat = materialDucteriaCatalogRow(ductTypeId);
      if (cat) {
        iconSvg = String(cat.icon_svg || "").trim();
      }
    }
    if (!/^#[0-9A-Fa-f]{6}$/i.test(ductColor) && ductTypeId) {
      const cat2 = materialDucteriaCatalogRow(ductTypeId);
      if (cat2 && cat2.color) {
        ductColor = String(cat2.color).trim();
      }
    }
    if (!/^#[0-9A-Fa-f]{6}$/i.test(ductColor)) {
      ductColor = "#F97316";
    }
    ductColor = ductColor.toLowerCase();
    const hideLbl = chipHidesLabelForIcons(iconBootstrap, iconSvg);
    const w = 56;
    const h = 36;
    let rect = null;
    let txt = null;
    const chipObjects = [];
    if (!hideLbl) {
      rect = new fabric.Rect({
        left: -w / 2,
        top: -h / 2,
        width: w,
        height: h,
        rx: 6,
        ry: 6,
        fill: "transparent",
        stroke: "transparent",
        strokeWidth: 0,
        selectable: false,
        evented: false,
      });
      txt = new fabric.Text(title.slice(0, 36), {
        left: 0,
        top: 0,
        originX: "center",
        originY: "center",
        fontSize: 10,
        fill: "#f8fafc",
        fontFamily: "system-ui,-apple-system,sans-serif",
        fontWeight: "600",
        selectable: false,
        evented: false,
        shadow: new fabric.Shadow({
          color: "rgba(0,0,0,0.75)",
          blur: 4,
          offsetX: 0,
          offsetY: 1,
        }),
      });
      chipObjects.push(rect, txt);
    }
    ensureChipGroupHasChildObjects(chipObjects);
    const geomEq = placementXYScaleFromRow(row);
    const topPivotMd = equipoLikeRowUsesTopPivot(row);
    const g = new fabric.Group(chipObjects, {
      left: geomEq.x,
      top: geomEq.y,
      angle: Number(row.rotation) || 0,
      scaleX: geomEq.scaleX,
      scaleY: geomEq.scaleY,
      originX: "center",
      originY: topPivotMd ? "top" : "center",
      subTargetCheck: false,
      lockRotation: false,
      lockScalingX: false,
      lockScalingY: false,
      lockUniScaling: false,
      hasRotatingPoint: false,
      visible: materialDucteriaEffectiveVisible(),
      evented: materialDucteriaEffectiveVisible(),
      selectable: materialDucteriaEffectiveVisible(),
      objectCaching: false,
    });
    g._legacyPlacementPivotCenter = !topPivotMd;
    g.customType = "planMaterialDucteria";
    g.item_type = "material_ducteria";
    g.isRepeaterPlacement = false;
    g.label = title;
    g.ductTypeId = ductTypeId;
    g.ductTypeName = ductTypeName || title;
    g.equipoId = 0;
    g.equipoName = g.ductTypeName;
    g.placementId = row.id;
    {
      const __hydrId = row.id != null ? Number(row.id) : NaN;
      g._placementHydratedFromDb = Number.isFinite(__hydrId) && __hydrId > 0;
    }
    g._equipoTxt = txt;
    g._equipoRect = rect;
    g._iconBootstrap = iconBootstrap;
    g._iconSvg = iconSvg;
    g.ductTypeColor = ductColor;
    if (m.plan_anchor && typeof m.plan_anchor === "object" && Number.isFinite(Number(m.plan_anchor.ix))) {
      g._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
    /* Catálogo actual: solo color; datos legados con SVG siguen funcionando. */
    if (iconSvg !== "") {
      attachEquipoIconGraphic(g, iconBootstrap, iconSvg);
    } else {
      attachMaterialDucteriaColorGraphic(g, ductColor);
    }
    return g;
  }

  /** Muestra de color para material de ductería (sin SVG): mismo patrón que las barras. */
  function attachMaterialDucteriaColorGraphic(g, colorHex) {
    if (!g || g.customType !== "planMaterialDucteria") {
      return;
    }
    const fill = /^#[0-9A-Fa-f]{6}$/.test(String(colorHex || ""))
      ? String(colorHex).toLowerCase()
      : "#f97316";
    g.ductTypeColor = fill;
    placementSilentFabricUpdates++;
    try {
      const keepLayoutMd = saveFabricGroupCanvasTransform(g);
      if (g._equipoFabIcon) {
        try {
          g.remove(g._equipoFabIcon);
        } catch (eRm) {
          /* ignorar */
        }
        g._equipoFabIcon = null;
      }
      if (!g._equipoTxt && g._equipoRect) {
        try {
          g.remove(g._equipoRect);
        } catch (e0) {
          /* ignorar */
        }
        g._equipoRect = null;
      }
      const sz = 24;
      const swatch = new fabric.Rect({
        width: sz,
        height: sz,
        rx: 5,
        ry: 5,
        fill: fill,
        stroke: "rgba(15,23,42,0.35)",
        strokeWidth: 1,
        originX: "center",
        originY: "center",
        left: g._equipoTxt ? -50 : 0,
        top: 0,
        selectable: false,
        evented: false,
        objectCaching: false,
      });
      g._equipoFabIcon = swatch;
      if (g._equipoTxt) {
        addChipIconBetweenRectAndLabel(g, swatch, g._equipoTxt, true);
      } else {
        try {
          g.add(swatch);
        } catch (eAdd) {
          /* ignorar */
        }
        if (typeof g.addWithUpdate === "function") {
          g.addWithUpdate();
        }
        removeChipPlaceholderFromGroup(g);
        if (typeof g.addWithUpdate === "function") {
          g.addWithUpdate();
        }
      }
      restoreFabricGroupTransformAfterLayout(g, keepLayoutMd);
      canvas.requestRenderAll();
    } finally {
      placementSilentFabricUpdates--;
    }
  }

  /* ===========================================================================
     Formas dibujadas de material de ductería (líneas / rectángulos redondeados).
     Mismo patrón que las "formas de barras", pero coloreadas con el color del
     material elegido en el catálogo. Sólo viven en el módulo Ductería‑cableado.
     =========================================================================*/
  function normalizeDuctFormaColor(hex) {
    const c = String(hex || "").trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(c)) {
      return c.toLowerCase();
    }
    return DUCT_FORMA_STROKE_DEFAULT;
  }

  function ductFormaSelectableFabric() {
    return ductStudio && materialDucteriaEffectiveVisible();
  }

  function ductFormaEventedFabric() {
    return materialDucteriaEffectiveVisible();
  }

  function removeDuctFormaShapePreview() {
    if (ductFormaShapePreview) {
      try {
        canvas.remove(ductFormaShapePreview);
      } catch (eRm) {
        /* ignore */
      }
      ductFormaShapePreview = null;
    }
  }

  function clearDuctFormaShapeDraft() {
    ductFormaShapeDrag = null;
    ductFormaPenState = null;
    removeDuctFormaShapePreview();
    canvas.requestRenderAll();
  }

  /** Cancela el trazo activo de la pluma (ESC, cambio de herramienta, etc.). */
  function cancelDuctFormaPenPath(reason) {
    if (!ductFormaPenState) {
      return;
    }
    ductFormaPenState = null;
    removeDuctFormaShapePreview();
    canvas.requestRenderAll();
    if (reason) {
      setStatus(reason);
    }
  }

  function updateDuctFormaShapeToolbarUI() {
    if (!ductStudio) return;
    document.querySelectorAll("[data-ducteria-shape]").forEach(function (btn) {
      const k = btn.getAttribute("data-ducteria-shape");
      btn.classList.toggle("plan-tool--shape-active", k === ductFormaDrawKind);
    });
  }

  function refreshDuctFormaStrokeColor(o) {
    if (!o || o.customType !== "planMaterialDucteriaForma") return;
    const col = normalizeDuctFormaColor(o.ductTypeColor);
    try {
      o.set({ stroke: col });
    } catch (eStr) {
      /* ignore */
    }
  }

  function applyPlanMaterialDucteriaFormaIdentity(o, row) {
    o.placementId = row.id;
    o.label = String(row.label || "");
    o.item_type = "material_ducteria_forma";
    o.customType = "planMaterialDucteriaForma";
    const vis = materialDucteriaEffectiveVisible();
    o.set({
      visible: vis,
      evented: vis,
      selectable: vis,
      objectCaching: false,
    });
    const m = rowMeta(row);
    const isLineKind = String(o.materialDucteriaFormaKind || "").toLowerCase() === "line";
    if (
      !isLineKind &&
      m.plan_anchor &&
      typeof m.plan_anchor === "object" &&
      Number.isFinite(Number(m.plan_anchor.ix))
    ) {
      o._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
    if (isLineKind) {
      const ix1 = Number(m.ix1);
      const iy1 = Number(m.iy1);
      const ix2 = Number(m.ix2);
      const iy2 = Number(m.iy2);
      if (
        Number.isFinite(ix1) &&
        Number.isFinite(iy1) &&
        Number.isFinite(ix2) &&
        Number.isFinite(iy2)
      ) {
        o._lineImageEndpoints = { ix1: ix1, iy1: iy1, ix2: ix2, iy2: iy2 };
      }
      /* Identidad por nodo: si el meta trae node_id_a/b lo conservamos. Para datos legacy
         (sin IDs) el regenerador hará un agrupamiento espacial y les asignará uno. */
      const nia = String(m.node_id_a || "").trim();
      const nib = String(m.node_id_b || "").trim();
      if (nia) o.nodeIdA = nia;
      if (nib) o.nodeIdB = nib;
    }
  }

  function syncMaterialDucteriaFormaCatalogFromMeta(o, row) {
    const m = rowMeta(row);
    const did = Number(m.duct_type_id ?? row.duct_type_id ?? 0);
    o.ductTypeId = did > 0 ? did : 0;
    o.ductTypeName = String(m.duct_type_name ?? row.duct_type_name ?? "");
    let col = String(m.duct_type_color ?? "").trim();
    if (!/^#[0-9A-Fa-f]{6}$/i.test(col) && did) {
      const cat = materialDucteriaCatalogRow(did);
      if (cat && cat.color) {
        col = String(cat.color).trim();
      }
      if (cat && !o.ductTypeName && cat.name) {
        o.ductTypeName = String(cat.name);
      }
    }
    o.ductTypeColor = normalizeDuctFormaColor(col);
    if (!String(row.label || "").trim() && o.ductTypeName) {
      o.label = o.ductTypeName;
    }
    refreshDuctFormaStrokeColor(o);
  }

  function applyMaterialDucteriaCatalogToFormaShape(o, ductTypeId, cat) {
    const id = Number(ductTypeId) || 0;
    o.ductTypeId = id;
    const name = cat && cat.name ? String(cat.name).trim() : "Material";
    o.ductTypeName = name;
    o.label = name;
    const col = cat && cat.color ? String(cat.color).trim() : "";
    o.ductTypeColor = normalizeDuctFormaColor(col);
    refreshDuctFormaStrokeColor(o);
    try {
      if (o.setCoords) {
        o.setCoords(true);
      }
    } catch (eC) {
      /* ignore */
    }
    canvas.requestRenderAll();
  }

  function materialDucteriaFormaFromRow(row) {
    function finishHydrate(o) {
      if (o) syncMaterialDucteriaFormaCatalogFromMeta(o, row);
      return o;
    }
    const m = rowMeta(row);
    const kind = String(m.shape_kind || "").toLowerCase();
    const stroke = normalizeDuctFormaColor(m.duct_type_color || m.stroke);
    const sw = Number(m.stroke_width || m.strokeWidth || DUCT_FORMA_STROKE_WIDTH) || DUCT_FORMA_STROKE_WIDTH;
    let fillStr = m.fill;
    if (fillStr === undefined || fillStr === null || fillStr === "" || fillStr === "transparent") {
      fillStr = "transparent";
    }
    const geom = placementXYScaleFromRow(row);

    if (kind === "line") {
      const Lcv = getFloorImageLayout();
      const hasIx =
        Number.isFinite(Number(m.ix1)) &&
        Number.isFinite(Number(m.iy1)) &&
        Number.isFinite(Number(m.ix2)) &&
        Number.isFinite(Number(m.iy2));
      let x1, y1, x2, y2;
      if (Lcv && Lcv.s > 0 && hasIx) {
        x1 = Lcv.floorLeft + Number(m.ix1) * Lcv.s;
        y1 = Lcv.floorTop + Number(m.iy1) * Lcv.s;
        x2 = Lcv.floorLeft + Number(m.ix2) * Lcv.s;
        y2 = Lcv.floorTop + Number(m.iy2) * Lcv.s;
      } else {
        x1 = Number(m.x1);
        y1 = Number(m.y1);
        x2 = Number(m.x2);
        y2 = Number(m.y2);
      }
      if (typeof console !== "undefined") {
        console.log("[ducteria] HYDRATE line", {
          canvasW: canvas.getWidth(),
          canvasH: canvas.getHeight(),
          layout: Lcv,
          hasIx: hasIx,
          metaXY: { x1: m.x1, y1: m.y1, x2: m.x2, y2: m.y2 },
          metaIxy: { ix1: m.ix1, iy1: m.iy1, ix2: m.ix2, iy2: m.iy2 },
          computed: { x1, y1, x2, y2 },
        });
      }
      const ln = new fabric.Line([x1, y1, x2, y2], {
        stroke: stroke,
        strokeWidth: sw,
        strokeUniform: true,
        strokeLineCap: "round",
        objectCaching: false,
        angle: 0,
      });
      ln.materialDucteriaFormaKind = "line";
      applyPlanMaterialDucteriaFormaIdentity(ln, row);
      try {
        if (ln.setCoords) ln.setCoords(true);
      } catch (eSc) {
        /* ignore */
      }
      return finishHydrate(ln);
    }

    if (kind === "roundrect") {
      const sx = geom.scaleX || 1;
      const sy = geom.scaleY || 1;
      const wTotal = Number(m.width) > 0 ? Number(m.width) : 80;
      const hTotal = Number(m.height) > 0 ? Number(m.height) : 48;
      const wLoc = wTotal / sx;
      const hLoc = hTotal / sy;
      const fall = function (v, fb) {
        const n = Number(v);
        return Number.isFinite(n) && n >= 0 ? n : fb;
      };
      const rxDef = Number(m.rx) > 0 ? Number(m.rx) : 12;
      const rtl = fall(m.r_tl, rxDef) / sx;
      const rtr = fall(m.r_tr, rxDef) / sx;
      const rbr = fall(m.r_br, rxDef) / sx;
      const rbl = fall(m.r_bl, rxDef) / sx;
      const r = fabricRoundRectBarraFromCorners(
        geom.x,
        geom.y,
        wLoc,
        hLoc,
        rtl,
        rtr,
        rbr,
        rbl,
        fillStr === "transparent" ? "transparent" : fillStr,
        stroke,
        sw,
        sx,
        sy,
        Number(row.rotation) || 0
      );
      r.materialDucteriaFormaKind = "roundrect";
      r.barraRoundRectW = wLoc;
      r.barraRoundRectH = hLoc;
      r.barraCornerRTL = rtl;
      r.barraCornerRTR = rtr;
      r.barraCornerRBR = rbr;
      r.barraCornerRBL = rbl;
      applyPlanMaterialDucteriaFormaIdentity(r, row);
      return finishHydrate(r);
    }

    return finishHydrate(null);
  }

  function materialDucteriaFormaMetaFromObject(o) {
    const sc = metaScaleXYForPersist(o);
    const k = String(o.materialDucteriaFormaKind || "").toLowerCase() || "line";
    const meta = {
      shape_kind: k,
      stroke: normalizeDuctFormaColor(o.ductTypeColor || o.stroke),
      stroke_width: Number(o.strokeWidth || DUCT_FORMA_STROKE_WIDTH) || DUCT_FORMA_STROKE_WIDTH,
      fill:
        o.fill === undefined || o.fill === null || o.fill === ""
          ? "transparent"
          : String(o.fill),
      scaleX: sc.scaleX,
      scaleY: sc.scaleY,
    };
    if (k === "line") {
      const e = lineEndpointsInCanvas(o);
      let cx1, cy1, cx2, cy2;
      if (e) {
        cx1 = e.x1;
        cy1 = e.y1;
        cx2 = e.x2;
        cy2 = e.y2;
      } else {
        const lf = Number(o.left) || 0;
        const tp = Number(o.top) || 0;
        const sx = Math.abs(Number(o.scaleX) || 1);
        const sy = Math.abs(Number(o.scaleY) || 1);
        cx1 = lf + (Number(o.x1) || 0) * sx;
        cy1 = tp + (Number(o.y1) || 0) * sy;
        cx2 = lf + (Number(o.x2) || 0) * sx;
        cy2 = tp + (Number(o.y2) || 0) * sy;
      }
      meta.x1 = cx1;
      meta.y1 = cy1;
      meta.x2 = cx2;
      meta.y2 = cy2;
      const Lcv = getFloorImageLayout();
      if (Lcv && Lcv.s > 0) {
        meta.ix1 = (cx1 - Lcv.floorLeft) / Lcv.s;
        meta.iy1 = (cy1 - Lcv.floorTop) / Lcv.s;
        meta.ix2 = (cx2 - Lcv.floorLeft) / Lcv.s;
        meta.iy2 = (cy2 - Lcv.floorTop) / Lcv.s;
      }
      ensureDuctLineNodeIds(o);
      meta.node_id_a = o.nodeIdA || "";
      meta.node_id_b = o.nodeIdB || "";
      if (typeof console !== "undefined") {
        console.log("[ducteria] SAVE line meta", {
          canvasW: canvas.getWidth(),
          canvasH: canvas.getHeight(),
          layout: Lcv,
          world: { cx1, cy1, cx2, cy2 },
          image: { ix1: meta.ix1, iy1: meta.iy1, ix2: meta.ix2, iy2: meta.iy2 },
          nodeIds: { a: meta.node_id_a, b: meta.node_id_b },
        });
      }
    } else if (k === "roundrect") {
      const sx = Math.abs(Number(o.scaleX) || 1);
      const sy = Math.abs(Number(o.scaleY) || 1);
      const wLoc = Number(o.barraRoundRectW);
      const hLoc = Number(o.barraRoundRectH);
      if (Number.isFinite(wLoc) && wLoc > 0 && Number.isFinite(hLoc) && hLoc > 0) {
        meta.width = Math.abs(wLoc) * sx;
        meta.height = Math.abs(hLoc) * sy;
      } else {
        meta.width = Math.abs(Number(o.width) || 0) * sx;
        meta.height = Math.abs(Number(o.height) || 0) * sy;
      }
      meta.r_tl = Math.abs(Number(o.barraCornerRTL) || 0) * sx;
      meta.r_tr = Math.abs(Number(o.barraCornerRTR) || 0) * sx;
      meta.r_br = Math.abs(Number(o.barraCornerRBR) || 0) * sx;
      meta.r_bl = Math.abs(Number(o.barraCornerRBL) || 0) * sx;
      meta.rx = (meta.r_tl + meta.r_tr + meta.r_br + meta.r_bl) / 4;
      meta.ry = meta.rx;
    }
    const did = Number(o.ductTypeId);
    if (did > 0) {
      meta.duct_type_id = did;
      meta.duct_type_name = String(o.ductTypeName || "");
      meta.duct_type_color = normalizeDuctFormaColor(o.ductTypeColor);
    }
    return meta;
  }

  /**
   * Reposiciona el endpoint indicado ("A" = (x1,y1) o "B" = (x2,y2)) de una línea
   * de ductería a las coordenadas mundiales (x,y), manteniendo el otro endpoint fijo
   * y recalculando bounding box. También actualiza `_lineImageEndpoints`.
   */
  function setDuctLineEndpointTo(line, which, x, y) {
    if (!line || String(line.type || "").toLowerCase() !== "line") return;
    const e = lineEndpointsInCanvas(line);
    if (!e) return;
    let nx1, ny1, nx2, ny2;
    if (which === "A") {
      nx1 = x;
      ny1 = y;
      nx2 = e.x2;
      ny2 = e.y2;
    } else {
      nx1 = e.x1;
      ny1 = e.y1;
      nx2 = x;
      ny2 = y;
    }
    const minX = Math.min(nx1, nx2);
    const minY = Math.min(ny1, ny2);
    const wPx = Math.abs(nx2 - nx1);
    const hPx = Math.abs(ny2 - ny1);
    line.set({
      x1: nx1,
      y1: ny1,
      x2: nx2,
      y2: ny2,
      left: minX,
      top: minY,
      width: wPx,
      height: hPx,
      scaleX: 1,
      scaleY: 1,
      angle: 0,
    });
    if (line.setCoords) line.setCoords(true);
    const Lcv = getFloorImageLayout();
    if (Lcv && Lcv.s > 0) {
      line._lineImageEndpoints = {
        ix1: (nx1 - Lcv.floorLeft) / Lcv.s,
        iy1: (ny1 - Lcv.floorTop) / Lcv.s,
        ix2: (nx2 - Lcv.floorLeft) / Lcv.s,
        iy2: (ny2 - Lcv.floorTop) / Lcv.s,
      };
    }
  }

  /**
   * Identifica las líneas de ductería cuyos extremos coinciden (dentro de la tolerancia)
   * con el centro mundial dado. Devuelve [{line, which: 'A'|'B'}].
   */
  function findDuctLinesAtPoint(cx, cy, tol) {
    const tolerance = Number.isFinite(tol) ? tol : DUCT_NODE_TOLERANCE * 2;
    const out = [];
    canvas.getObjects().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaForma") return;
      if (String(o.materialDucteriaFormaKind || "").toLowerCase() !== "line") return;
      const e = lineEndpointsInCanvas(o);
      if (!e) return;
      if (Math.hypot(e.x1 - cx, e.y1 - cy) <= tolerance) {
        out.push({ line: o, which: "A" });
      }
      if (Math.hypot(e.x2 - cx, e.y2 - cy) <= tolerance) {
        out.push({ line: o, which: "B" });
      }
    });
    return out;
  }

  /** Snapshot serializable de un objeto de ductería para historial / rehidratación. */
  function snapshotDuctFormaObject(o) {
    if (!o) return null;
    try {
      const meta = materialDucteriaFormaMetaFromObject(o);
      return {
        kind: "material_ducteria_forma",
        row: {
          id: null, /* el id de BD se reasigna al guardar; aquí sólo nos importa la forma. */
          label: String(o.label || ""),
          item_type: "material_ducteria_forma",
          pos_x: Number(o.left) || 0,
          pos_y: Number(o.top) || 0,
          rotation: Number(o.angle) || 0,
          meta: meta,
        },
        ductTypeId: Number(o.ductTypeId) || 0,
        ductTypeName: String(o.ductTypeName || ""),
        ductTypeColor: normalizeDuctFormaColor(o.ductTypeColor || ""),
        placementId: o.placementId || null,
      };
    } catch (eSn) {
      if (typeof console !== "undefined") {
        console.warn("[ducteria] snapshot falló", eSn);
      }
      return null;
    }
  }

  /** Habilita o deshabilita el botón Deshacer del toolbar de ductería. */
  function updateDuctUndoButtonUI() {
    const btn = document.getElementById("btn-plan-ducteria-undo");
    if (!btn) return;
    const enabled = ductStudio && ductHistory.length > 0;
    btn.disabled = !enabled;
    btn.setAttribute("aria-disabled", enabled ? "false" : "true");
    btn.title = enabled
      ? "Deshacer último cambio (Ctrl/Cmd+Z) — quedan " +
        ductHistory.length +
        " paso(s)"
      : "Deshacer (sin acciones por revertir)";
  }

  /** Agrega una entrada al historial de ductería (limitando tamaño). */
  function pushDuctHistory(entry) {
    if (!entry || ductHistorySuppressed > 0) return;
    ductHistory.push(entry);
    while (ductHistory.length > DUCT_HISTORY_MAX) {
      ductHistory.shift();
    }
    updateDuctUndoButtonUI();
  }

  function clearDuctHistory() {
    ductHistory.length = 0;
    updateDuctUndoButtonUI();
  }

  /**
   * Construye un snapshot serializable de un objeto del módulo Barras (zona, barra o
   * forma de barra). Reutiliza las funciones de persistencia ya existentes para garantizar
   * que el objeto rehidratado sea idéntico al original.
   */
  function snapshotBarrasObject(o) {
    if (!o) return null;
    try {
      const ct = o.customType;
      const pose = placementPersistPose(o);
      if (ct === "planMarker") {
        const metaMk = {
          count1: Number(o.metaCount1) || 0,
          count2: Number(o.metaCount2) || 0,
        };
        try {
          const paMk = planAnchorPayloadFromObject(o);
          if (paMk) metaMk.plan_anchor = paMk;
        } catch (eAp) {
          /* ignore */
        }
        return {
          kind: "planMarker",
          placementId: o.placementId || null,
          row: {
            id: null,
            item_type: o.item_type || "zona",
            label: o.label || "",
            pos_x: pose.pos_x,
            pos_y: pose.pos_y,
            rotation: pose.rotation,
            meta: metaMk,
          },
        };
      }
      if (ct === "planBarra") {
        const scB = metaScaleXYForPersist(o);
        const metaBr = {
          barra_id: Number(o.barraId) || 0,
          barra_name: String(o.barraName || ""),
          barra_color: normalizeBarraColor(o.barraColor),
          barra_icon_bootstrap: String(o._iconBootstrap || ""),
          barra_icon_svg: metaIconSvgForPersist(o._iconSvg),
          cantidad_nodos: Number(o.barraCantidadNodos) >= 0 ? Math.floor(Number(o.barraCantidadNodos)) : 0,
          scaleX: scB.scaleX,
          scaleY: scB.scaleY,
        };
        const brCok = Number(o.barraCableadoNodosOk);
        if (Number.isFinite(brCok) && brCok >= 0) {
          metaBr.cableado_nodos_ok = Math.floor(brCok);
        }
        try {
          const paBr = planAnchorPayloadFromObject(o);
          if (paBr) metaBr.plan_anchor = paBr;
        } catch (eAp2) {
          /* ignore */
        }
        try {
          appendCableadoDoneMetaTo(metaBr, o);
        } catch (eCd) {
          /* ignore */
        }
        return {
          kind: "planBarra",
          placementId: o.placementId || null,
          row: {
            id: null,
            item_type: "barra",
            label: o.label || "",
            pos_x: pose.pos_x,
            pos_y: pose.pos_y,
            rotation: pose.rotation,
            meta: metaBr,
          },
        };
      }
      if (ct === "planBarraForma") {
        const metaBf = barraFormaMetaFromObject(o);
        try {
          const paBf = planAnchorPayloadFromObject(o);
          if (paBf) metaBf.plan_anchor = paBf;
        } catch (eAp3) {
          /* ignore */
        }
        return {
          kind: "planBarraForma",
          placementId: o.placementId || null,
          row: {
            id: null,
            item_type: "barra_forma",
            label: o.label || "",
            pos_x: pose.pos_x,
            pos_y: pose.pos_y,
            rotation: pose.rotation,
            meta: metaBf,
          },
        };
      }
      return null;
    } catch (eBs) {
      if (typeof console !== "undefined") {
        console.warn("[barras] snapshot falló", eBs);
      }
      return null;
    }
  }

  function updateBarrasUndoButtonUI() {
    const btn = document.getElementById("btn-plan-barras-undo");
    if (!btn) return;
    const enabled = barrasMode && barrasHistory.length > 0;
    btn.disabled = !enabled;
    btn.setAttribute("aria-disabled", enabled ? "false" : "true");
    btn.title = enabled
      ? "Deshacer último cambio (Ctrl/Cmd+Z) — quedan " +
        barrasHistory.length +
        " paso(s)"
      : "Deshacer (sin acciones por revertir)";
  }

  function pushBarrasHistory(entry) {
    if (!entry || barrasHistorySuppressed > 0) return;
    barrasHistory.push(entry);
    while (barrasHistory.length > BARRAS_HISTORY_MAX) {
      barrasHistory.shift();
    }
    updateBarrasUndoButtonUI();
  }

  function clearBarrasHistory() {
    barrasHistory.length = 0;
    updateBarrasUndoButtonUI();
  }

  function undoBarrasHistory() {
    if (!barrasMode || barrasHistory.length === 0) {
      setStatus("Nada por deshacer.");
      return;
    }
    const entry = barrasHistory.pop();
    barrasHistorySuppressed += 1;
    try {
      if (entry.type === "create" && entry.payload && entry.payload.obj) {
        const obj = entry.payload.obj;
        if (canvas.getObjects().indexOf(obj) >= 0) {
          try {
            canvas.discardActiveObject();
          } catch (eDA) {
            /* ignore */
          }
          canvas.remove(obj);
        }
        setStatus("Deshecho: creación revertida.");
      } else if (entry.type === "delete" && entry.payload && entry.payload.snapshot) {
        const snap = entry.payload.snapshot;
        const row = snap.row || {};
        const obj = placementFromRow(row);
        if (obj) {
          canvas.add(obj);
          try {
            reflowAnchoredPlacements();
          } catch (eRf) {
            /* ignore */
          }
          try {
            canvas.setActiveObject(obj);
          } catch (eSa) {
            /* ignore */
          }
          canvas.requestRenderAll();
          setStatus("Deshecho: elemento restaurado.");
        } else {
          setStatus("No se pudo restaurar el elemento eliminado.");
        }
      } else if (entry.type === "modify" && entry.payload && entry.payload.obj) {
        const obj = entry.payload.obj;
        const before = entry.payload.before;
        if (
          canvas.getObjects().indexOf(obj) >= 0 &&
          before &&
          before.row
        ) {
          const m = before.row.meta || {};
          obj.set({
            left: Number(before.row.pos_x) || obj.left,
            top: Number(before.row.pos_y) || obj.top,
            angle: Number(before.row.rotation) || 0,
            scaleX: Number(m.scaleX) || obj.scaleX,
            scaleY: Number(m.scaleY) || obj.scaleY,
          });
          if (typeof obj.setCoords === "function") {
            obj.setCoords(true);
          }
          canvas.requestRenderAll();
          setStatus("Deshecho: cambio revertido.");
        }
      }
      bumpPlacementLocalMutation();
      schedulePlacementsSave();
    } catch (eUn) {
      if (typeof console !== "undefined") {
        console.error("[barras] error al deshacer", eUn);
      }
      setStatus("Error al deshacer: " + (eUn && eUn.message ? eUn.message : "desconocido"));
    } finally {
      barrasHistorySuppressed -= 1;
      updateBarrasUndoButtonUI();
    }
  }

  /** Ejecuta el deshacer: revierte la última entrada del historial. */
  function undoDuctHistory() {
    if (!ductStudio || ductHistory.length === 0) {
      setStatus("Nada por deshacer.");
      return;
    }
    const entry = ductHistory.pop();
    ductHistorySuppressed += 1;
    try {
      if (entry.type === "create" && entry.payload && entry.payload.obj) {
        const obj = entry.payload.obj;
        if (canvas.getObjects().indexOf(obj) >= 0) {
          try {
            canvas.discardActiveObject();
          } catch (eDA) {
            /* ignore */
          }
          canvas.remove(obj);
        }
        setStatus("Deshecho: creación revertida.");
      } else if (entry.type === "delete" && entry.payload && entry.payload.snapshot) {
        const snap = entry.payload.snapshot;
        const row = snap.row || {};
        if (snap.ductTypeId > 0) {
          row.meta = row.meta || {};
          row.meta.duct_type_id = snap.ductTypeId;
          row.meta.duct_type_name = snap.ductTypeName;
          row.meta.duct_type_color = snap.ductTypeColor;
        }
        const obj = placementFromRow(row);
        if (obj) {
          canvas.add(obj);
          try {
            reflowAnchoredPlacements();
          } catch (eRf) {
            /* ignore */
          }
          try {
            canvas.setActiveObject(obj);
          } catch (eSa) {
            /* ignore */
          }
          canvas.requestRenderAll();
          setStatus("Deshecho: forma restaurada.");
        } else {
          setStatus("No se pudo restaurar la forma eliminada.");
        }
      } else if (entry.type === "modify" && entry.payload && entry.payload.obj) {
        const obj = entry.payload.obj;
        const before = entry.payload.before;
        if (canvas.getObjects().indexOf(obj) >= 0 && before && before.row && before.row.meta) {
          const m = before.row.meta;
          const kind = String(obj.materialDucteriaFormaKind || "").toLowerCase();
          if (kind === "line") {
            obj._lineImageEndpoints = {
              ix1: Number(m.ix1),
              iy1: Number(m.iy1),
              ix2: Number(m.ix2),
              iy2: Number(m.iy2),
            };
            const Lcv = getFloorImageLayout();
            if (Lcv && Lcv.s > 0) {
              const nx1 = Lcv.floorLeft + Number(m.ix1) * Lcv.s;
              const ny1 = Lcv.floorTop + Number(m.iy1) * Lcv.s;
              const nx2 = Lcv.floorLeft + Number(m.ix2) * Lcv.s;
              const ny2 = Lcv.floorTop + Number(m.iy2) * Lcv.s;
              obj.set({
                x1: nx1,
                y1: ny1,
                x2: nx2,
                y2: ny2,
                left: Math.min(nx1, nx2),
                top: Math.min(ny1, ny2),
                width: Math.abs(nx2 - nx1),
                height: Math.abs(ny2 - ny1),
                scaleX: 1,
                scaleY: 1,
                angle: 0,
              });
              if (typeof obj.setCoords === "function") {
                obj.setCoords(true);
              }
            }
          } else {
            obj.set({
              left: Number(before.row.pos_x) || obj.left,
              top: Number(before.row.pos_y) || obj.top,
              angle: Number(before.row.rotation) || 0,
              scaleX: Number(m.scaleX) || obj.scaleX,
              scaleY: Number(m.scaleY) || obj.scaleY,
            });
            if (typeof obj.setCoords === "function") {
              obj.setCoords(true);
            }
          }
          try {
            regenerateDuctLineNodes();
          } catch (eRn) {
            /* ignore */
          }
          canvas.requestRenderAll();
          setStatus("Deshecho: cambio revertido.");
        }
      }
      bumpPlacementLocalMutation();
      schedulePlacementsSave();
    } catch (eUn) {
      if (typeof console !== "undefined") {
        console.error("[ducteria] error al deshacer", eUn);
      }
      setStatus("Error al deshacer: " + (eUn && eUn.message ? eUn.message : "desconocido"));
    } finally {
      ductHistorySuppressed -= 1;
      updateDuctUndoButtonUI();
    }
  }

  function commitMaterialDucteriaFormaObject(o, options) {
    options = options || {};
    o.customType = "planMaterialDucteriaForma";
    o.item_type = "material_ducteria_forma";
    o.label = o.label || "";
    const inherited = options.inheritDuctType;
    const hasInherited = !!(inherited && Number(inherited.id) > 0);
    if (hasInherited) {
      o.ductTypeId = Number(inherited.id);
      o.ductTypeName = String(inherited.name || "");
      o.ductTypeColor = normalizeDuctFormaColor(inherited.color || "");
      o.label = o.ductTypeName || o.label || "";
      try {
        refreshDuctFormaStrokeColor(o);
      } catch (eRsc) {
        /* ignore */
      }
    } else {
      o.ductTypeId = 0;
      o.ductTypeName = "";
      o.ductTypeColor = normalizeDuctFormaColor("");
    }
    const vis = materialDucteriaEffectiveVisible();
    if (typeof console !== "undefined") {
      console.log("[ducteria] commit shape", {
        type: o.materialDucteriaFormaKind,
        vis,
        layerVisible: planMaterialDucteriaLayerVisible,
        ductStudio,
        inherited: hasInherited ? inherited : null,
      });
    }
    o.set({
      visible: vis,
      evented: vis,
      selectable: vis,
    });
    canvas.add(o);
    canvas.setActiveObject(o);
    canvas.requestRenderAll();
    bumpPlacementLocalMutation();
    try {
      regenerateDuctLineNodes();
    } catch (eRg) {
      /* ignore */
    }
    /* Historial: registrar creación para poder deshacer. */
    pushDuctHistory({
      type: "create",
      payload: { obj: o, snapshot: snapshotDuctFormaObject(o) },
    });
    const catList = cfg.materialDucteriaCatalog || [];
    if (typeof console !== "undefined") {
      console.log("[ducteria] shape añadida al lienzo. catálogo entradas:", catList.length);
    }
    if (hasInherited) {
      setStatus(
        "Trayectoria continuada — hereda material: " +
          (o.ductTypeName || "(sin nombre)") +
          ". Unión marcada como nodo."
      );
      schedulePlacementsSave();
    } else if (options.skipModal) {
      setStatus("Segmento creado sin material (continúa el trazo).");
      schedulePlacementsSave();
    } else if (catList.length > 0) {
      openDuctFormaTipoModal(o);
    } else {
      setStatus("Forma creada (sin catálogo de material). Se guardará igual.");
      schedulePlacementsSave();
    }
  }

  function openDuctFormaTipoModal(o) {
    pendingDuctFormaAssign = o;
    const modalEl = document.getElementById("modal-ducteria-forma-tipo");
    const sel = document.getElementById("modal-ducteria-forma-select");
    if (typeof console !== "undefined") {
      console.log("[ducteria] abrir modal", {
        modalEl: !!modalEl,
        sel: !!sel,
        bootstrap: typeof bootstrap !== "undefined",
      });
    }
    if (!modalEl || !sel) {
      pendingDuctFormaAssign = null;
      setStatus("Forma guardada (el modal de selección no estaba disponible).");
      schedulePlacementsSave();
      return;
    }
    sel.value = "";
    setStatus("Selecciona el tipo de material de ductería para esta forma.");
    if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
      if (typeof console !== "undefined") {
        console.warn("[ducteria] bootstrap.Modal no disponible; guardando sin asignar material");
      }
      pendingDuctFormaAssign = null;
      setStatus("Forma guardada sin material (Bootstrap no cargado).");
      schedulePlacementsSave();
    }
  }

  function wireDuctFormaTipoModal() {
    const modalEl = document.getElementById("modal-ducteria-forma-tipo");
    const btnOk = document.getElementById("modal-ducteria-forma-confirm");
    if (!modalEl || !btnOk || !ductStudio) return;
    /* Al cerrar sin elegir (X, ESC, "Cancelar" o click fuera): conservamos la forma con su color
       por defecto y la guardamos. El usuario puede reclasificarla luego desde el inspector. */
    modalEl.addEventListener("hidden.bs.modal", function () {
      if (!pendingDuctFormaAssign) return;
      pendingDuctFormaAssign = null;
      /* Si el usuario eligió omitir durante un trazo de pluma, no volvemos a abrir el modal
         para los siguientes segmentos del mismo trazo. */
      if (ductFormaPenState) {
        ductFormaPenState.modalDismissed = true;
      }
      bumpPlacementLocalMutation();
      schedulePlacementsSave();
      setStatus("Forma guardada sin material. Puedes asignarle uno más tarde.");
    });
    btnOk.addEventListener("click", function () {
      const sel = document.getElementById("modal-ducteria-forma-select");
      const id = sel ? parseInt(String(sel.value), 10) : 0;
      if (!id) {
        setStatus("Selecciona un material del catálogo (o cierra el modal para guardarla sin material).");
        return;
      }
      const o = pendingDuctFormaAssign;
      pendingDuctFormaAssign = null;
      const cat = materialDucteriaCatalogRow(id);
      if (!o || canvas.getObjects().indexOf(o) < 0) {
        if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
          bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        return;
      }
      applyMaterialDucteriaCatalogToFormaShape(o, id, cat);
      /* Propagación de herencia: si el usuario está trazando con la pluma y acaba de elegir
         un material para el segmento recién creado, el siguiente segmento que dibuje hereda
         automáticamente este tipo (no vuelve a abrir el modal). */
      if (ductFormaPenState) {
        ductFormaPenState.inheritedDuctType = {
          id: Number(o.ductTypeId) || Number(id) || 0,
          name: String(o.ductTypeName || (cat && cat.name) || ""),
          color: normalizeDuctFormaColor(
            o.ductTypeColor || (cat && cat.color) || ""
          ),
        };
        if (typeof console !== "undefined") {
          console.log(
            "[ducteria] pluma: herencia propagada tras elegir material",
            ductFormaPenState.inheritedDuctType
          );
        }
      }
      if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
      try {
        regenerateDuctLineNodes();
      } catch (eRgn) {
        /* ignore */
      }
      schedulePlacementsSave();
      const nm = cat && cat.name ? String(cat.name) : "Material";
      setStatus(
        ductFormaPenState
          ? "Material de ductería: " + nm + ". Los siguientes segmentos lo heredarán."
          : "Material de ductería: " + nm + "."
      );
      syncInspectorFromSelection();
    });
  }

  const DUCT_NODE_RADIUS = 8;
  /** Tolerancia para expulsar outliers durante la consolidación del nodo. */
  const DUCT_NODE_TOLERANCE = 25;
  /** Tolerancia más generosa para el agrupamiento inicial de líneas heredadas sin nodeId.
     Si líneas viejas visualmente convergen pero quedaron con derivas grandes, este radio
     mayor evita que cada extremo termine en su propio cluster solitario. */
  const DUCT_LEGACY_CLUSTER_TOL = 60;
  /** Radio extra al arrastrar un nodo para "imantar" cualquier extremo visualmente cercano. */
  const DUCT_NODE_DRAG_PICKUP = 50;
  /** Radio del snap de la pluma a extremos existentes (mientras se dibuja). */
  const DUCT_PEN_SNAP_RADIUS = 32;

  /* Modelo de grafo: cada extremo de una línea de ductería tiene un identificador de nodo
     persistente (nodeIdA / nodeIdB). Dos extremos con el mismo nodeId son el "mismo nodo"
     sin importar derivas. Esto hace que arrastrar un nodo mueva siempre exactamente las
     líneas correctas, y se conserva la matriz aun al cargar el plano. */
  let _ductNodeIdCounter = 0;
  function newDuctNodeId() {
    _ductNodeIdCounter += 1;
    return (
      "dn" +
      Date.now().toString(36) +
      "_" +
      _ductNodeIdCounter.toString(36) +
      Math.random().toString(36).slice(2, 6)
    );
  }
  /** Garantiza que una línea tenga nodeIdA/nodeIdB asignados (les pone uno nuevo si falta). */
  function ensureDuctLineNodeIds(line) {
    if (!line || line.customType !== "planMaterialDucteriaForma") return;
    if (String(line.materialDucteriaFormaKind || "").toLowerCase() !== "line") return;
    if (!line.nodeIdA) line.nodeIdA = newDuctNodeId();
    if (!line.nodeIdB) line.nodeIdB = newDuctNodeId();
  }
  /** Devuelve la propiedad nodeId del extremo solicitado ("A" o "B"). */
  function ductLineNodeIdFor(line, which) {
    if (!line) return null;
    return which === "A" ? line.nodeIdA || null : line.nodeIdB || null;
  }
  /** Asigna a la línea el nodeId indicado en el extremo "A" o "B". Pasa "" para limpiar. */
  function setDuctLineNodeId(line, which, nodeId) {
    if (!line) return;
    const v = nodeId == null ? "" : String(nodeId);
    if (which === "A") line.nodeIdA = v;
    else line.nodeIdB = v;
  }
  /** Une todas las apariciones de oldId al newId en todas las líneas del canvas. */
  function reassignDuctNodeId(oldId, newId) {
    if (!oldId || !newId || oldId === newId) return;
    canvas.getObjects().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaForma") return;
      if (o.nodeIdA === oldId) o.nodeIdA = newId;
      if (o.nodeIdB === oldId) o.nodeIdB = newId;
    });
  }
  /** Devuelve [{line, which}] de TODAS las líneas que comparten un nodeId. */
  function findDuctLinesByNodeId(nodeId) {
    const out = [];
    if (!nodeId) return out;
    canvas.getObjects().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaForma") return;
      if (String(o.materialDucteriaFormaKind || "").toLowerCase() !== "line") return;
      if (o.nodeIdA === nodeId) out.push({ line: o, which: "A" });
      if (o.nodeIdB === nodeId) out.push({ line: o, which: "B" });
    });
    return out;
  }

  /** Regenera todos los nodos visibles en cruces/uniones de líneas de ductería. */
  function regenerateDuctLineNodes() {
    canvas.getObjects().slice().forEach(function (o) {
      if (o && o.customType === "planMaterialDucteriaNodo") {
        try {
          canvas.remove(o);
        } catch (eRm) {
          /* ignore */
        }
      }
    });
    /* Paso 0: limpieza de líneas degeneradas (largo ~0). Antes generaban un nodo
       "fantasma" porque sus dos extremos coincidían y formaban un cluster de 2. */
    let removedDegenerate = 0;
    canvas.getObjects().slice().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaForma") return;
      if (String(o.materialDucteriaFormaKind || "").toLowerCase() !== "line") return;
      const e = lineEndpointsInCanvas(o);
      if (!e) return;
      const len = Math.hypot(e.x2 - e.x1, e.y2 - e.y1);
      if (len < 2) {
        if (typeof console !== "undefined") {
          console.log("[ducteria] limpieza: removiendo línea degenerada", {
            len: len,
            endpoints: e,
            nodeIdA: o.nodeIdA,
            nodeIdB: o.nodeIdB,
          });
        }
        try {
          canvas.remove(o);
          removedDegenerate += 1;
        } catch (eRmL) {
          /* ignore */
        }
      }
    });
    if (removedDegenerate > 0) {
      try {
        bumpPlacementLocalMutation();
        schedulePlacementsSave();
      } catch (eSchSv) {
        /* ignore */
      }
    }
    /* Paso 1: aseguramos nodeIdA/B en todas las líneas. Para líneas legacy sin IDs hacemos
       agrupamiento espacial y les asignamos un mismo ID a los extremos del mismo cluster.
       Las líneas nuevas (creadas por la pluma) ya traen IDs persistentes. */
    const allLines = canvas.getObjects().filter(function (o) {
      return (
        o &&
        o.customType === "planMaterialDucteriaForma" &&
        String(o.materialDucteriaFormaKind || "").toLowerCase() === "line"
      );
    });
    const legacyEndpoints = [];
    allLines.forEach(function (o) {
      const e = lineEndpointsInCanvas(o);
      if (!e) return;
      if (!o.nodeIdA) legacyEndpoints.push({ x: e.x1, y: e.y1, line: o, which: "A" });
      if (!o.nodeIdB) legacyEndpoints.push({ x: e.x2, y: e.y2, line: o, which: "B" });
    });
    if (legacyEndpoints.length > 0) {
      const used = new Array(legacyEndpoints.length).fill(false);
      for (let i = 0; i < legacyEndpoints.length; i++) {
        if (used[i]) continue;
        const cluster = [];
        const queue = [i];
        used[i] = true;
        while (queue.length > 0) {
          const idx = queue.shift();
          const p = legacyEndpoints[idx];
          cluster.push(p);
          for (let j = 0; j < legacyEndpoints.length; j++) {
            if (used[j]) continue;
            const q = legacyEndpoints[j];
            if (Math.hypot(p.x - q.x, p.y - q.y) <= DUCT_LEGACY_CLUSTER_TOL) {
              used[j] = true;
              queue.push(j);
            }
          }
        }
        const sharedId = newDuctNodeId();
        cluster.forEach(function (p) {
          setDuctLineNodeId(p.line, p.which, sharedId);
        });
        if (typeof console !== "undefined" && cluster.length > 1) {
          console.log("[ducteria] legacy cluster asignado", {
            sharedId: sharedId,
            tamanio: cluster.length,
            tolerancia: DUCT_LEGACY_CLUSTER_TOL,
          });
        }
      }
    }
    /* Paso 2: agrupamos endpoints por nodeId. Cada grupo de tamaño >= 2 forma un nodo
       visible y dragueable. Posición = centro promedio. */
    const groupsById = {};
    allLines.forEach(function (o) {
      const e = lineEndpointsInCanvas(o);
      if (!e) return;
      const idA = o.nodeIdA;
      const idB = o.nodeIdB;
      if (idA) {
        if (!groupsById[idA]) groupsById[idA] = [];
        groupsById[idA].push({ x: e.x1, y: e.y1, line: o, which: "A" });
      }
      if (idB) {
        if (!groupsById[idB]) groupsById[idB] = [];
        groupsById[idB].push({ x: e.x2, y: e.y2, line: o, which: "B" });
      }
    });
    const vis = materialDucteriaEffectiveVisible();
    /* Distancia máxima permitida entre el centroide del nodo y un extremo para que ese
       extremo siga considerándose miembro. Si el usuario movió una línea por su cuenta,
       sus extremos quedan lejos del nodo y se "eyectan" (se les borra el nodeId) para
       evitar que la consolidación los regrese de golpe al centro. */
    const REJECT_DISTANCE = DUCT_NODE_TOLERANCE * 3;
    Object.keys(groupsById).forEach(function (nodeId) {
      let cluster = groupsById[nodeId];
      if (!cluster || cluster.length < 2) return;
      let cx = 0;
      let cy = 0;
      /* Iteramos: calcula centroide, expulsa outliers, repite hasta estabilizar. */
      let attempts = 0;
      while (attempts < 5) {
        attempts += 1;
        cx = 0;
        cy = 0;
        cluster.forEach(function (p) {
          cx += p.x;
          cy += p.y;
        });
        cx /= cluster.length;
        cy /= cluster.length;
        const inliers = [];
        const outliers = [];
        cluster.forEach(function (p) {
          if (Math.hypot(p.x - cx, p.y - cy) <= REJECT_DISTANCE) {
            inliers.push(p);
          } else {
            outliers.push(p);
          }
        });
        if (outliers.length === 0) {
          break;
        }
        outliers.forEach(function (p) {
          /* Limpiamos nodeId del extremo lejano; la próxima regeneración volverá a
             agruparlo con quien le quede cerca (o lo dejará suelto). */
          setDuctLineNodeId(p.line, p.which, "");
        });
        cluster = inliers;
        if (cluster.length < 2) break;
      }
      if (cluster.length < 2) return;
      /* Consolidación: igualamos todos los extremos del grupo al centro exacto del nodo.
         Así la identidad espacial y la lógica del grafo coinciden, y futuras operaciones
         (arrastrar, rotar, redibujar) no introducen derivas. */
      cluster.forEach(function (p) {
        setDuctLineEndpointTo(p.line, p.which, cx, cy);
      });
      const col =
        (cluster[0].line && cluster[0].line.ductTypeColor) ||
        DUCT_FORMA_STROKE_DEFAULT;
      const node = new fabric.Circle({
        left: cx,
        top: cy,
        originX: "center",
        originY: "center",
        radius: DUCT_NODE_RADIUS,
        fill: col,
        stroke: "#ffffff",
        strokeWidth: 2,
        selectable: vis,
        evented: vis,
        hasControls: false,
        hasBorders: false,
        hasRotatingPoint: false,
        lockRotation: true,
        lockScalingX: true,
        lockScalingY: true,
        lockSkewingX: true,
        lockSkewingY: true,
        hoverCursor: "move",
        moveCursor: "grabbing",
        /* Usamos bounding box (no perPixel) para que cualquier clic dentro del cuadrado
           inscrito del nodo cuente. Antes con perPixelTargetFind=true un clic 1px afuera
           del círculo agarraba la línea de abajo y la movía sola, dando la impresión de
           que "el nodo se desprende". */
        perPixelTargetFind: false,
        padding: 6,
        objectCaching: false,
        visible: vis,
      });
      node.customType = "planMaterialDucteriaNodo";
      node.nodeId = nodeId;
      /* Memorizamos exactamente las líneas/endpoints del cluster para que el arrastre
         use estas referencias y no dependa de una nueva detección por tolerancia. */
      node._clusterEndpoints = cluster.map(function (p) {
        return { line: p.line, which: p.which };
      });
      canvas.add(node);
      try {
        canvas.bringToFront(node);
      } catch (eBt) {
        /* ignore */
      }
    });
    canvas.requestRenderAll();
  }

  /**
   * Busca el endpoint de alguna línea de ductería existente cercana al punto (x,y).
   * Devuelve {x, y, source} si encuentra uno dentro del umbral, o null.
   */
  function findNearestDuctLineEndpoint(x, y, thresholdWorld) {
    let best = null;
    let bestDist = thresholdWorld;
    canvas.getObjects().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaForma") return;
      if (String(o.materialDucteriaFormaKind || "").toLowerCase() !== "line") return;
      const e = lineEndpointsInCanvas(o);
      if (!e) return;
      const dA = Math.hypot(x - e.x1, y - e.y1);
      if (dA <= bestDist) {
        bestDist = dA;
        best = { x: e.x1, y: e.y1, source: o, which: "A" };
      }
      const dB = Math.hypot(x - e.x2, y - e.y2);
      if (dB <= bestDist) {
        bestDist = dB;
        best = { x: e.x2, y: e.y2, source: o, which: "B" };
      }
    });
    return best;
  }

  /** Si Shift está presionado, restringe la línea a 0°/45°/90°/135° desde (x0,y0). */
  function snapLineEndpointIfShift(x0, y0, x1, y1, e) {
    if (!e || !e.shiftKey) {
      return { x: x1, y: y1 };
    }
    const dx = x1 - x0;
    const dy = y1 - y0;
    const absDx = Math.abs(dx);
    const absDy = Math.abs(dy);
    const ratio = absDx === 0 ? Infinity : absDy / absDx;
    if (ratio < 0.4142) {
      return { x: x1, y: y0 };
    }
    if (ratio > 2.4142) {
      return { x: x0, y: y1 };
    }
    const len = Math.max(absDx, absDy);
    const sx = dx >= 0 ? 1 : -1;
    const sy = dy >= 0 ? 1 : -1;
    return { x: x0 + sx * len, y: y0 + sy * len };
  }

  /** Si Shift está presionado, fuerza el rectángulo a cuadrado desde (x0,y0). */
  function snapRectCornerIfShift(x0, y0, x1, y1, e) {
    if (!e || !e.shiftKey) {
      return { x: x1, y: y1 };
    }
    const dx = x1 - x0;
    const dy = y1 - y0;
    const side = Math.max(Math.abs(dx), Math.abs(dy));
    const sx = dx >= 0 ? 1 : -1;
    const sy = dy >= 0 ? 1 : -1;
    return { x: x0 + sx * side, y: y0 + sy * side };
  }

  function updateDuctFormaShapeDrag(opt) {
    if (!ductFormaShapeDrag || !ductStudio) return;
    const ptr = canvas.getPointer(opt.e);
    const x0 = ductFormaShapeDrag.x0;
    const y0 = ductFormaShapeDrag.y0;
    const k = ductFormaShapeDrag.kind;
    if (k !== "roundrect") return;
    const pe = snapRectCornerIfShift(x0, y0, ptr.x, ptr.y, opt.e);
    removeDuctFormaShapePreview();
    const previewStroke = "rgba(37,99,235,0.85)";
    const previewFill = "rgba(37,99,235,0.08)";
    const B = barrasDragBounds(x0, y0, pe);
    const w = Math.max(B.w, 1);
    const h = Math.max(B.h, 1);
    const rr = Math.min(18, w / 5, h / 5);
    const pv = fabricRoundRectBarraFromCorners(
      B.cx,
      B.cy,
      w,
      h,
      rr,
      rr,
      rr,
      rr,
      previewFill,
      previewStroke,
      DUCT_FORMA_STROKE_WIDTH,
      1,
      1,
      0
    );
    pv.set({ selectable: false, evented: false });
    pv.customType = "ductFormaPreview";
    ductFormaShapePreview = pv;
    canvas.add(pv);
    canvas.requestRenderAll();
  }

  /** Crea y commitea una línea de ductería entre dos puntos del lienzo. */
  function createDuctFormaLineSegment(x0, y0, x1, y1, inheritedDuctType, options) {
    options = options || {};
    try {
      const ln = new fabric.Line([x0, y0, x1, y1], {
        stroke: DUCT_FORMA_STROKE_DEFAULT,
        strokeWidth: DUCT_FORMA_STROKE_WIDTH,
        strokeUniform: true,
        strokeLineCap: "round",
        objectCaching: false,
      });
      ln.materialDucteriaFormaKind = "line";
      ln.nodeIdA = options.startNodeId || newDuctNodeId();
      ln.nodeIdB = options.endNodeId || newDuctNodeId();
      const Lct = getFloorImageLayout();
      if (Lct && Lct.s > 0) {
        ln._lineImageEndpoints = {
          ix1: (x0 - Lct.floorLeft) / Lct.s,
          iy1: (y0 - Lct.floorTop) / Lct.s,
          ix2: (x1 - Lct.floorLeft) / Lct.s,
          iy2: (y1 - Lct.floorTop) / Lct.s,
        };
      }
      if (typeof console !== "undefined") {
        console.log("[ducteria] segmento creado", {
          x0,
          y0,
          x1,
          y1,
          endpoints: ln._lineImageEndpoints,
          inherit: inheritedDuctType,
          nodeIdA: ln.nodeIdA,
          nodeIdB: ln.nodeIdB,
        });
      }
      commitMaterialDucteriaFormaObject(ln, {
        inheritDuctType: inheritedDuctType,
        skipModal: !!options.skipModal,
      });
      return ln;
    } catch (eLn) {
      if (typeof console !== "undefined") {
        console.error("[ducteria] error al crear línea", eLn);
      }
      setStatus("Error al crear la línea: " + (eLn && eLn.message ? eLn.message : "desconocido"));
      return null;
    }
  }

  /** Actualiza la vista previa de la pluma de Illustrator (clic-clic) en mouse:move. */
  function updateDuctFormaPenPreview(opt) {
    if (!ductFormaPenState || !ductStudio || ductFormaDrawKind !== "line") {
      return;
    }
    const ptr = canvas.getPointer(opt.e);
    const x0 = ductFormaPenState.lastPoint.x;
    const y0 = ductFormaPenState.lastPoint.y;
    let pe = snapLineEndpointIfShift(x0, y0, ptr.x, ptr.y, opt.e);
    const endSnap = findNearestDuctLineEndpoint(pe.x, pe.y, DUCT_PEN_SNAP_RADIUS);
    if (endSnap) {
      pe = { x: endSnap.x, y: endSnap.y };
    }
    removeDuctFormaShapePreview();
    const previewStroke = "rgba(37,99,235,0.85)";
    const pv = new fabric.Line([x0, y0, pe.x, pe.y], {
      stroke: previewStroke,
      strokeWidth: DUCT_FORMA_STROKE_WIDTH,
      strokeUniform: true,
      strokeLineCap: "round",
      strokeDashArray: [6, 4],
      selectable: false,
      evented: false,
      objectCaching: false,
    });
    pv.customType = "ductFormaPreview";
    ductFormaShapePreview = pv;
    canvas.add(pv);
    canvas.requestRenderAll();
  }

  /**
   * Maneja un clic (mouse:up sin arrastre) en modo pluma de línea.
   * - Primer clic: fija el ancla inicial.
   * - Clics siguientes: cierran un segmento y dejan el último ancla como inicio del siguiente.
   * Devuelve true si consumió el evento.
   */
  function handleDuctFormaPenClick(opt) {
    if (!ductStudio || ductFormaDrawKind !== "line") {
      return false;
    }
    if (!guardPlacementsReadyForAdd()) {
      if (typeof console !== "undefined") {
        console.log("[ducteria] pen click bloqueado: placements aún no listos");
      }
      return false;
    }
    const ptr = canvas.getPointer(opt.e);
    let px = ptr.x;
    let py = ptr.y;
    let inheritedFromClick = null;
    let snappedFromExisting = false;
    if (ductFormaPenState) {
      const sh = snapLineEndpointIfShift(
        ductFormaPenState.lastPoint.x,
        ductFormaPenState.lastPoint.y,
        px,
        py,
        opt.e
      );
      px = sh.x;
      py = sh.y;
    }
    let snappedNodeId = null;
    const endSnap = findNearestDuctLineEndpoint(px, py, DUCT_PEN_SNAP_RADIUS);
    if (endSnap) {
      px = endSnap.x;
      py = endSnap.y;
      snappedFromExisting = true;
      const src = endSnap.source;
      if (src) {
        /* La línea origen del snap conserva un nodeId persistente para ese extremo;
           lo asignamos al ancla actual para garantizar que las siguientes operaciones
           (regenerar nodo, arrastrar) sepan que comparten exactamente el mismo punto. */
        ensureDuctLineNodeIds(src);
        snappedNodeId = ductLineNodeIdFor(src, endSnap.which);
      }
      if (src && Number(src.ductTypeId) > 0) {
        inheritedFromClick = {
          id: Number(src.ductTypeId),
          name: String(src.ductTypeName || ""),
          color: normalizeDuctFormaColor(src.ductTypeColor || ""),
        };
      }
    }
    if (!ductFormaPenState) {
      ductFormaPenState = {
        lastPoint: { x: px, y: py },
        previousPoint: null,
        lastSegment: null,
        inheritedDuctType: inheritedFromClick,
        startedFromExistingEndpoint: snappedFromExisting,
        currentNodeId: snappedNodeId || newDuctNodeId(),
      };
      if (typeof console !== "undefined") {
        console.log("[ducteria] pluma: primer ancla", ductFormaPenState);
      }
      setStatus(
        inheritedFromClick
          ? "Pluma: ancla inicial sobre extremo existente. Hereda " + (inheritedFromClick.name || "material") + ". Haz clic para el siguiente punto (Esc cancela)."
          : "Pluma: ancla inicial fija. Haz clic para el siguiente punto (Shift = ortogonal/45°, Esc cancela)."
      );
      return true;
    }
    const x0 = ductFormaPenState.lastPoint.x;
    const y0 = ductFormaPenState.lastPoint.y;
    const dist = Math.hypot(px - x0, py - y0);
    if (dist < 2) {
      if (typeof console !== "undefined") {
        console.log("[ducteria] pluma: clic sobre el mismo ancla, cierro trazo");
      }
      cancelDuctFormaPenPath("Pluma: trazo cerrado.");
      return true;
    }
    const effectiveInherited =
      ductFormaPenState.inheritedDuctType || inheritedFromClick || null;
    const skipModal = !effectiveInherited && !!ductFormaPenState.modalDismissed;
    const prevModalDismissed = !!ductFormaPenState.modalDismissed;
    removeDuctFormaShapePreview();
    /* Identidad por nodo: el ancla inicial del segmento es el nodeId actual del trazo. El
       ancla final puede ser el nodeId del extremo donde se hizo snap (si lo hubo) o uno
       nuevo. Tras crear el segmento, ese nodeId final se vuelve el "actual" para que el
       próximo segmento herede el mismo punto. */
    const startNodeId = ductFormaPenState.currentNodeId || newDuctNodeId();
    const endNodeId = snappedNodeId || newDuctNodeId();
    const segLine = createDuctFormaLineSegment(x0, y0, px, py, effectiveInherited, {
      skipModal,
      startNodeId: startNodeId,
      endNodeId: endNodeId,
    });
    ductFormaPenState = {
      lastPoint: { x: px, y: py },
      previousPoint: { x: x0, y: y0 },
      lastSegment: segLine || null,
      inheritedDuctType: effectiveInherited,
      startedFromExistingEndpoint: snappedFromExisting,
      modalDismissed: prevModalDismissed,
      currentNodeId: endNodeId,
    };
    if (typeof console !== "undefined") {
      console.log("[ducteria] pluma: segmento agregado, ancla avanza", ductFormaPenState);
    }
    return true;
  }

  function finishDuctFormaShapeDrag(opt) {
    if (typeof console !== "undefined") {
      console.log("[ducteria] finishDuctFormaShapeDrag", {
        hasDrag: !!ductFormaShapeDrag,
        ductStudio: ductStudio,
      });
    }
    if (!ductFormaShapeDrag || !ductStudio) return;
    const ptr = canvas.getPointer(opt.e);
    const x0 = ductFormaShapeDrag.x0;
    const y0 = ductFormaShapeDrag.y0;
    const k = ductFormaShapeDrag.kind;
    ductFormaShapeDrag = null;
    removeDuctFormaShapePreview();
    if (k !== "roundrect") {
      return;
    }
    const pe = snapRectCornerIfShift(x0, y0, ptr.x, ptr.y, opt.e);
    const dist = Math.hypot(pe.x - x0, pe.y - y0);
    if (typeof console !== "undefined") {
      console.log("[ducteria] drag terminado", { kind: k, x0, y0, x1: pe.x, y1: pe.y, dist, shift: !!(opt.e && opt.e.shiftKey) });
    }
    if (dist < 4) {
      setStatus("Arrastra un poco más para crear la forma.");
      return;
    }

    if (k === "roundrect") {
      const B = barrasDragBounds(x0, y0, pe);
      if (B.w < 4 || B.h < 4) {
        setStatus("Arrastra un poco más para crear la forma.");
        return;
      }
      try {
        const w = Math.max(B.w, 4);
        const h = Math.max(B.h, 4);
        const rr = Math.min(18, w / 5, h / 5);
        const r = fabricRoundRectBarraFromCorners(
          B.cx,
          B.cy,
          w,
          h,
          rr,
          rr,
          rr,
          rr,
          "transparent",
          DUCT_FORMA_STROKE_DEFAULT,
          DUCT_FORMA_STROKE_WIDTH,
          1,
          1,
          0
        );
        r.materialDucteriaFormaKind = "roundrect";
        commitMaterialDucteriaFormaObject(r, { inheritDuctType: null });
      } catch (eRr) {
        if (typeof console !== "undefined") {
          console.error("[ducteria] error al crear rectángulo", eRr);
        }
        setStatus("Error al crear el rectángulo: " + (eRr && eRr.message ? eRr.message : "desconocido"));
      }
    }
  }

  function refreshEquipoVisual(g) {
    if (!g || !isPlanEquipoLikeObject(g)) return;
    const t = String(g.label || g.equipoName || "Equipo").slice(0, 36);
    /* Chips solo ícono (p. ej. CCTV): no addWithUpdate — recalcula el grupo y suele corromper angle con originY top. */
    if (!g._equipoTxt) {
      canvas.requestRenderAll();
      return;
    }
    const keepEq = saveFabricGroupCanvasTransform(g);
    g._equipoTxt.set("text", t);
    g._equipoTxt.set(
      "visible",
      !chipHidesLabelForIcons(g._iconBootstrap, g._iconSvg)
    );
    if (typeof g.addWithUpdate === "function") {
      g.addWithUpdate();
    }
    restoreFabricGroupTransformAfterLayout(g, keepEq);
    canvas.requestRenderAll();
  }

  function barraGroupFromRow(row) {
    const m = rowMeta(row);
    const barraId = Number(m.barra_id ?? row.barra_id ?? 0);
    const barraName = String(m.barra_name ?? row.barra_name ?? "");
    const title = String(row.label || barraName || "Barra");
    let iconBootstrap = String(m.barra_icon_bootstrap ?? "").trim();
    let iconSvg = String(m.barra_icon_svg ?? "").trim();
    let barraColor = String(m.barra_color ?? "").trim();
    if (!/^#[0-9A-Fa-f]{6}$/i.test(barraColor) && barraId) {
      const catBr = barraCatalogRow(barraId);
      if (catBr && catBr.color) {
        barraColor = String(catBr.color).trim();
      }
    }
    barraColor = normalizeBarraColor(barraColor);
    const hideLbl = chipHidesLabelForIcons(iconBootstrap, iconSvg);
    const w = 128;
    const h = 22;
    let rect = null;
    let txt = null;
    const chipObjects = [];
    if (!hideLbl) {
      rect = new fabric.Rect({
        left: -w / 2,
        top: -h / 2,
        width: w,
        height: h,
        rx: 8,
        ry: 8,
        fill: "transparent",
        stroke: "transparent",
        strokeWidth: 0,
        selectable: false,
        evented: false,
      });
      txt = new fabric.Text(title.slice(0, 40), {
        left: 0,
        top: 0,
        originX: "center",
        originY: "center",
        fontSize: 11,
        fill: "#f8fafc",
        fontFamily: "system-ui,-apple-system,sans-serif",
        fontWeight: "600",
        selectable: false,
        evented: false,
        shadow: new fabric.Shadow({
          color: "rgba(0,0,0,0.75)",
          blur: 4,
          offsetX: 0,
          offsetY: 1,
        }),
      });
      chipObjects.push(rect, txt);
    }
    ensureChipGroupHasChildObjects(chipObjects);
    const geomBr = placementXYScaleFromRow(row);
    const barSelectable =
      planBarrasLayerVisible &&
      !barraEsSoloVistaEnPlano() &&
      !cableadoStudio;
    const barEvented =
      planBarrasLayerVisible &&
      !barraEsSoloVistaEnPlano() &&
      !(cableadoStudio && (planEditorReadOnly || planCableadoVisorReadOnly));
    const g = new fabric.Group(chipObjects, {
      left: geomBr.x,
      top: geomBr.y,
      angle: Number(row.rotation) || 0,
      scaleX: geomBr.scaleX,
      scaleY: geomBr.scaleY,
      originX: "center",
      originY: "center",
      subTargetCheck: false,
      lockRotation: false,
      lockScalingX: false,
      lockScalingY: false,
      lockUniScaling: false,
      hasRotatingPoint: false,
      visible: planBarrasLayerVisible,
      evented: barEvented,
      selectable: barSelectable,
      objectCaching: false,
    });
    g.customType = "planBarra";
    g.item_type = "barra";
    g.label = title;
    g.barraId = barraId;
    g.barraName = barraName || title;
    g.barraColor = barraColor;
    const nodosRaw = m.cantidad_nodos ?? m.barra_cantidad_nodos;
    const nodosN = Number(nodosRaw);
    g.barraCantidadNodos = Number.isFinite(nodosN) && nodosN >= 0 ? Math.floor(nodosN) : 0;
    const cnOk = Number(m.cableado_nodos_ok);
    g.barraCableadoNodosOk =
      Number.isFinite(cnOk) && cnOk >= 0 ? Math.floor(cnOk) : 0;
    hydrateCableadoDoneFromMeta(g, m);
    g.placementId = row.id;
    g._barraTxt = txt;
    g._barraRect = rect;
    g._iconBootstrap = iconBootstrap;
    g._iconSvg = iconSvg;
    if (m.plan_anchor && typeof m.plan_anchor === "object" && Number.isFinite(Number(m.plan_anchor.ix))) {
      g._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
    attachBarraIconGraphic(g, iconBootstrap, iconSvg, barraColor);
    refreshBarraVisual(g);
    applyBarraCableadoChipVisual(g);
    return g;
  }

  function refreshBarraVisual(g) {
    if (!g || g.customType !== "planBarra") return;
    const keepBr = saveFabricGroupCanvasTransform(g);
    const t = String(g.label || g.barraName || "Barra").slice(0, 40);
    if (g._barraTxt) {
      g._barraTxt.set("text", t);
      g._barraTxt.set(
        "visible",
        !chipHidesLabelForIcons(g._iconBootstrap, g._iconSvg)
      );
    }
    if (typeof g.addWithUpdate === "function") {
      g.addWithUpdate();
    }
    restoreFabricGroupTransformAfterLayout(g, keepBr);
    canvas.requestRenderAll();
    applyBarraCableadoChipVisual(g);
  }

  function barrasFormaSelectableFabric() {
    if (!planBarrasLayerVisible || barraEsSoloVistaEnPlano()) {
      return false;
    }
    if (cableadoStudio) {
      return false;
    }
    return (barrasMode && !ductStudio && !cableadoStudio) || ductStudio;
  }

  function barrasFormaEventedFabric() {
    if (cableadoStudio && (planEditorReadOnly || planCableadoVisorReadOnly)) {
      return false;
    }
    return planBarrasLayerVisible && !barraEsSoloVistaEnPlano();
  }

  function barrasFormaInteractive() {
    return barrasFormaSelectableFabric();
  }

  function removeBarrasShapePreview() {
    if (barrasShapePreview) {
      try {
        canvas.remove(barrasShapePreview);
      } catch (eRm) {
        /* ignore */
      }
      barrasShapePreview = null;
    }
  }

  function clearBarrasShapeDraft() {
    barrasShapeDrag = null;
    removeBarrasShapePreview();
    canvas.requestRenderAll();
  }

  /** Caja de arrastre en coords. de lienzo (x0,y0 → puntero). */
  function barrasDragBounds(x0, y0, ptr) {
    const left = Math.min(x0, ptr.x);
    const top = Math.min(y0, ptr.y);
    const w = Math.abs(ptr.x - x0);
    const h = Math.abs(ptr.y - y0);
    return {
      left: left,
      top: top,
      w: w,
      h: h,
      cx: left + w / 2,
      cy: top + h / 2,
    };
  }

  /** Semicírculo con la base horizontal abajo del cuadro de arrastre (arco hacia arriba). */
  function semicircleSvgPathAbsolute(left, top, w, h) {
    const r = Math.min(w / 2, h);
    const cx = left + w / 2;
    const yChord = top + h;
    const x1 = cx - r;
    const x2 = cx + r;
    return "M " + x1 + " " + yChord + " A " + r + " " + r + " 0 0 1 " + x2 + " " + yChord + " Z";
  }

  /** Limita el grosor del perfil de la L para que quepa dentro del rectángulo huella. */
  function clampLShapeThickness(w, h, t) {
    const wf = Math.max(4, Number(w) || 0);
    const hf = Math.max(4, Number(h) || 0);
    const maxT = Math.max(2, Math.min(wf, hf) * 0.49);
    return Math.min(Math.max(Number(t) || 2, 2), maxT);
  }

  /**
   * Barra en L con origen en el centro del huella (ancho w, alto h).
   * El grosor del material `t` es constante en coords locales (px del lienzo cuando scale=1).
   */
  function lShapeSvgPathCentered(w, h, t) {
    const wf = Math.max(4, Number(w) || 0);
    const hf = Math.max(4, Number(h) || 0);
    const tf = clampLShapeThickness(wf, hf, t);
    const x0 = -wf / 2;
    const y0 = -hf / 2;
    return (
      "M " +
      x0 +
      " " +
      y0 +
      " L " +
      (x0 + wf) +
      " " +
      y0 +
      " L " +
      (x0 + wf) +
      " " +
      (y0 + tf) +
      " L " +
      (x0 + tf) +
      " " +
      (y0 + tf) +
      " L " +
      (x0 + tf) +
      " " +
      (y0 + hf) +
      " L " +
      x0 +
      " " +
      (y0 + hf) +
      " Z"
    );
  }

  function fabricLShapeBarra(cx, cy, w, h, t, fill, stroke, sw, angle) {
    const d = lShapeSvgPathCentered(w, h, t);
    const p = new fabric.Path(d, {
      left: cx,
      top: cy,
      originX: "center",
      originY: "center",
      angle: angle || 0,
      scaleX: 1,
      scaleY: 1,
      fill: fill,
      stroke: stroke,
      strokeWidth: sw,
      strokeLineJoin: "miter",
      strokeUniform: true,
      objectCaching: false,
    });
    p.barraFormaKind = "lshape";
    p.barraLFootprintW = w;
    p.barraLFootprintH = h;
    p.barraLThicknessPx = clampLShapeThickness(w, h, t);
    return p;
  }

  /** Tras escalar con las asas: mantiene el grosor del material y ajusta solo el huella. */
  function normalizeLShapeFootprintAfterTransform(o) {
    if (!o || o.customType !== "planBarraForma" || o.barraFormaKind !== "lshape") {
      return;
    }
    if (placementsHydrating) {
      return;
    }
    const sw = Math.abs(Number(o.scaleX) || 1);
    const sh = Math.abs(Number(o.scaleY) || 1);
    if (Math.abs(sw - 1) < 1e-8 && Math.abs(sh - 1) < 1e-8) {
      return;
    }
    const cx = Number(o.left) || 0;
    const cy = Number(o.top) || 0;
    const ang = Number(o.angle) || 0;
    let wPx = typeof o.getScaledWidth === "function" ? o.getScaledWidth() : 0;
    let hPx = typeof o.getScaledHeight === "function" ? o.getScaledHeight() : 0;
    if (!(wPx > 2 && hPx > 2)) {
      return;
    }
    let tPx = Number(o.barraLThicknessPx);
    if (!Number.isFinite(tPx) || tPx <= 0) {
      tPx = clampLShapeThickness(wPx, hPx, Math.max(10, Math.min(wPx, hPx) * 0.24));
    }
    tPx = clampLShapeThickness(wPx, hPx, tPx);
    const np = fabricLShapeBarra(
      cx,
      cy,
      wPx,
      hPx,
      tPx,
      o.fill,
      o.stroke,
      Number(o.strokeWidth) || BARRA_FORMA_STROKE_WIDTH,
      ang
    );
    np.customType = "planBarraForma";
    np.item_type = "barra_forma";
    np.label = o.label || "";
    np.barraId = Number(o.barraId) || 0;
    np.barraName = String(o.barraName || "");
    np.barraColor = String(o.barraColor || "");
    np.barraCantidadNodos = Number(o.barraCantidadNodos) >= 0 ? Math.floor(Number(o.barraCantidadNodos)) : 0;
    np.barraCableadoNodosOk =
      Number(o.barraCableadoNodosOk) >= 0 ? Math.floor(Number(o.barraCableadoNodosOk)) : 0;
    np._iconBootstrap = String(o._iconBootstrap || "");
    np._iconSvg = o._iconSvg || "";
    np.placementId = o.placementId;
    np._planAnchor = o._planAnchor;
    const selFv = barrasFormaSelectableFabric();
    const evFv = barrasFormaEventedFabric();
    np.set({
      visible: typeof o.visible === "boolean" ? o.visible : planBarrasLayerVisible,
      evented: evFv,
      selectable: selFv,
    });
    const ix = canvas.getObjects().indexOf(o);
    canvas.remove(o);
    canvas.add(np);
    if (typeof canvas.moveTo === "function") {
      try {
        canvas.moveTo(np, Math.max(0, ix));
      } catch (eMv) {
        /* ignore */
      }
    }
    canvas.setActiveObject(np);
    canvas.requestRenderAll();
    refreshBarraFormaStrokeColor(np);
  }

  /**
   * Radios independientes por esquina (sentido horario: TL, TR, BR, BL).
   * Escala los radios si la suma en cada lado supera el ancho/alto (similar a border-radius CSS).
   */
  function roundRectCornerRadiiClamp(w, h, rtl, rtr, rbr, rbl) {
    w = Math.max(0, Number(w) || 0);
    h = Math.max(0, Number(h) || 0);
    let tl = Math.max(0, Number(rtl) || 0);
    let tr = Math.max(0, Number(rtr) || 0);
    let br = Math.max(0, Number(rbr) || 0);
    let bl = Math.max(0, Number(rbl) || 0);
    if (w <= 0 || h <= 0) {
      return [0, 0, 0, 0];
    }
    let f = 1;
    const sumTop = tl + tr;
    const sumBot = bl + br;
    const sumLeft = tl + bl;
    const sumRight = tr + br;
    if (sumTop > w && sumTop > 0) {
      f = Math.min(f, w / sumTop);
    }
    if (sumBot > w && sumBot > 0) {
      f = Math.min(f, w / sumBot);
    }
    if (sumLeft > h && sumLeft > 0) {
      f = Math.min(f, h / sumLeft);
    }
    if (sumRight > h && sumRight > 0) {
      f = Math.min(f, h / sumRight);
    }
    tl *= f;
    tr *= f;
    br *= f;
    bl *= f;
    return [tl, tr, br, bl];
  }

  /** Path SVG centrado en (0,0); el rectángulo va de (-w/2,-h/2) a (+w/2,+h/2). */
  function roundRectSvgPathCenteredString(w, h, rtl, rtr, rbr, rbl) {
    const cc = roundRectCornerRadiiClamp(w, h, rtl, rtr, rbr, rbl);
    const tl = cc[0];
    const tr = cc[1];
    const br = cc[2];
    const bl = cc[3];
    const x = -w / 2;
    const y = -h / 2;
    return (
      "M " +
      (x + tl) +
      " " +
      y +
      " L " +
      (x + w - tr) +
      " " +
      y +
      " A " +
      tr +
      " " +
      tr +
      " 0 0 1 " +
      (x + w) +
      " " +
      (y + tr) +
      " L " +
      (x + w) +
      " " +
      (y + h - br) +
      " A " +
      br +
      " " +
      br +
      " 0 0 1 " +
      (x + w - br) +
      " " +
      (y + h) +
      " L " +
      (x + bl) +
      " " +
      (y + h) +
      " A " +
      bl +
      " " +
      bl +
      " 0 0 1 " +
      x +
      " " +
      (y + h - bl) +
      " L " +
      x +
      " " +
      (y + tl) +
      " A " +
      tl +
      " " +
      tl +
      " 0 0 1 " +
      (x + tl) +
      " " +
      y +
      " Z"
    );
  }

  /**
   * Rectángulo redondeado como Path (permite radio distinto por esquina).
   * Dimensiones locales wLoc/hLoc; escala y ángulo como Fabric suele aplicar a las demás formas.
   */
  function fabricRoundRectBarraFromCorners(cx, cy, wLoc, hLoc, rtl, rtr, rbr, rbl, fill, stroke, sw, scaleX, scaleY, angle) {
    const cc = roundRectCornerRadiiClamp(wLoc, hLoc, rtl, rtr, rbr, rbl);
    const d = roundRectSvgPathCenteredString(wLoc, hLoc, cc[0], cc[1], cc[2], cc[3]);
    const p = new fabric.Path(d, {
      left: cx,
      top: cy,
      originX: "center",
      originY: "center",
      angle: angle || 0,
      scaleX: scaleX || 1,
      scaleY: scaleY || 1,
      fill: fill,
      stroke: stroke,
      strokeWidth: sw,
      strokeLineJoin: "round",
      strokeUniform: true,
      objectCaching: false,
    });
    p.barraFormaKind = "roundrect";
    p.barraRoundRectW = wLoc;
    p.barraRoundRectH = hLoc;
    p.barraCornerRTL = cc[0];
    p.barraCornerRTR = cc[1];
    p.barraCornerRBR = cc[2];
    p.barraCornerRBL = cc[3];
    return p;
  }

  /** Copia identidad de barra forma y reemplaza un rect redondeado legacy por Path con las mismas props visibles. */
  function migrateLegacyRoundRectRectToPath(o) {
    if (
      !o ||
      o.barraFormaKind !== "roundrect" ||
      String(o.type || "").toLowerCase() !== "rect"
    ) {
      return o;
    }
    const wLoc = Math.abs(Number(o.width) || 0);
    const hLoc = Math.abs(Number(o.height) || 0);
    const rxL = Math.abs(Number(o.rx) || 0);
    const ryL = Math.abs(Number(o.ry) || 0);
    const runi = rxL > 0 && ryL > 0 ? Math.min(rxL, ryL) : rxL || ryL || 0;
    const np = fabricRoundRectBarraFromCorners(
      Number(o.left) || 0,
      Number(o.top) || 0,
      wLoc,
      hLoc,
      runi,
      runi,
      runi,
      runi,
      o.fill,
      o.stroke,
      Number(o.strokeWidth) || BARRA_FORMA_STROKE_WIDTH,
      Number(o.scaleX) || 1,
      Number(o.scaleY) || 1,
      Number(o.angle) || 0
    );
    np.customType = "planBarraForma";
    np.item_type = "barra_forma";
    np.label = o.label || "";
    np.barraId = Number(o.barraId) || 0;
    np.barraName = String(o.barraName || "");
    np.barraColor = String(o.barraColor || "");
    np.barraCantidadNodos = Number(o.barraCantidadNodos) >= 0 ? Math.floor(Number(o.barraCantidadNodos)) : 0;
    np.barraCableadoNodosOk =
      Number(o.barraCableadoNodosOk) >= 0 ? Math.floor(Number(o.barraCableadoNodosOk)) : 0;
    np._iconBootstrap = String(o._iconBootstrap || "");
    np._iconSvg = o._iconSvg || "";
    np.placementId = o.placementId;
    np._planAnchor = o._planAnchor;
    const selFv = barrasFormaSelectableFabric();
    const evFv = barrasFormaEventedFabric();
    np.set({
      visible: typeof o.visible === "boolean" ? o.visible : planBarrasLayerVisible,
      evented: evFv,
      selectable: selFv,
    });
    const ix = canvas.getObjects().indexOf(o);
    canvas.remove(o);
    canvas.add(np);
    if (typeof canvas.moveTo === "function") {
      try {
        canvas.moveTo(np, Math.max(0, ix));
      } catch (eMv) {
        /* ignore */
      }
    }
    canvas.setActiveObject(np);
    canvas.requestRenderAll();
    refreshBarraFormaStrokeColor(np);
    return np;
  }

  /** Reconstruye la geometría del Path manteniendo centro, escala y ángulo. */
  function replacePlanBarraRoundRectFromCornerProps(o) {
    if (!o || o.barraFormaKind !== "roundrect") {
      return o;
    }
    let tgt = o;
    if (String(o.type || "").toLowerCase() === "rect") {
      tgt = migrateLegacyRoundRectRectToPath(o);
    }
    const cx = Number(tgt.left) || 0;
    const cy = Number(tgt.top) || 0;
    const wLoc = Math.abs(Number(tgt.barraRoundRectW) || 0);
    const hLoc = Math.abs(Number(tgt.barraRoundRectH) || 0);
    if (wLoc < 2 || hLoc < 2) {
      return tgt;
    }
    const np = fabricRoundRectBarraFromCorners(
      cx,
      cy,
      wLoc,
      hLoc,
      tgt.barraCornerRTL,
      tgt.barraCornerRTR,
      tgt.barraCornerRBR,
      tgt.barraCornerRBL,
      tgt.fill,
      tgt.stroke,
      Number(tgt.strokeWidth) || BARRA_FORMA_STROKE_WIDTH,
      Number(tgt.scaleX) || 1,
      Number(tgt.scaleY) || 1,
      Number(tgt.angle) || 0
    );
    np.customType = "planBarraForma";
    np.item_type = "barra_forma";
    np.label = tgt.label || "";
    np.barraId = Number(tgt.barraId) || 0;
    np.barraName = String(tgt.barraName || "");
    np.barraColor = String(tgt.barraColor || "");
    np.barraCantidadNodos = Number(tgt.barraCantidadNodos) >= 0 ? Math.floor(Number(tgt.barraCantidadNodos)) : 0;
    np.barraCableadoNodosOk =
      Number(tgt.barraCableadoNodosOk) >= 0 ? Math.floor(Number(tgt.barraCableadoNodosOk)) : 0;
    np._iconBootstrap = String(tgt._iconBootstrap || "");
    np._iconSvg = tgt._iconSvg || "";
    np.placementId = tgt.placementId;
    np._planAnchor = tgt._planAnchor;
    const selFv = barrasFormaSelectableFabric();
    const evFv = barrasFormaEventedFabric();
    np.set({
      visible: typeof tgt.visible === "boolean" ? tgt.visible : planBarrasLayerVisible,
      evented: evFv,
      selectable: selFv,
    });
    const ix = canvas.getObjects().indexOf(tgt);
    canvas.remove(tgt);
    canvas.add(np);
    if (typeof canvas.moveTo === "function") {
      try {
        canvas.moveTo(np, Math.max(0, ix));
      } catch (eMv2) {
        /* ignore */
      }
    }
    canvas.setActiveObject(np);
    canvas.requestRenderAll();
    refreshBarraFormaStrokeColor(np);
    bumpPlacementLocalMutation();
    schedulePlacementsSave();
    return np;
  }

  function fabricBarraPathFromSvgD(d, kind, stroke, sw) {
    const p = new fabric.Path(d, {
      fill: "transparent",
      stroke: stroke,
      strokeWidth: sw,
      strokeLineCap: "round",
      strokeLineJoin: "round",
      strokeUniform: true,
      objectCaching: false,
    });
    p.barraFormaKind = kind;
    return p;
  }

  function lineEndpointsInCanvas(line) {
    if (!line || String(line.type || "").toLowerCase() !== "line") {
      return null;
    }
    if (typeof line.calcTransformMatrix !== "function" || !fabric.util || typeof fabric.util.transformPoint !== "function") {
      return null;
    }
    try {
      const tm = line.calcTransformMatrix(false);
      let lp = null;
      if (typeof line.calcLinePoints === "function") {
        lp = line.calcLinePoints();
      }
      if (!lp) {
        const w = Math.abs(Number(line.x2) - Number(line.x1)) || 0;
        const h = Math.abs(Number(line.y2) - Number(line.y1)) || 0;
        const xMult = Number(line.x1) <= Number(line.x2) ? -1 : 1;
        const yMult = Number(line.y1) <= Number(line.y2) ? -1 : 1;
        lp = {
          x1: xMult * w * 0.5,
          y1: yMult * h * 0.5,
          x2: xMult * w * -0.5,
          y2: yMult * h * -0.5,
        };
      }
      const a = fabric.util.transformPoint(new fabric.Point(lp.x1, lp.y1), tm);
      const b = fabric.util.transformPoint(new fabric.Point(lp.x2, lp.y2), tm);
      return { x1: a.x, y1: a.y, x2: b.x, y2: b.y };
    } catch (eLc) {
      return null;
    }
  }

  function polygonPointsInCanvas(poly) {
    if (!poly || String(poly.type || "").toLowerCase() !== "polygon") {
      return [];
    }
    try {
      const matrix = poly.calcTransformMatrix(false);
      const pts = poly.points || [];
      const ox = poly.pathOffset && typeof poly.pathOffset.x === "number" ? poly.pathOffset.x : 0;
      const oy = poly.pathOffset && typeof poly.pathOffset.y === "number" ? poly.pathOffset.y : 0;
      return pts.map(function (pt) {
        const lx = (Number(pt.x) || 0) - ox;
        const ly = (Number(pt.y) || 0) - oy;
        const p = fabric.util.transformPoint(new fabric.Point(lx, ly), matrix);
        return { x: p.x, y: p.y };
      });
    } catch (ePo) {
      return [];
    }
  }

  function buildArrowPathObject(x1, y1, x2, y2, stroke, sw) {
    const dx = x2 - x1;
    const dy = y2 - y1;
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len;
    const uy = dy / len;
    const head = Math.min(18, len * 0.32);
    const bx = x2 - ux * head;
    const by = y2 - uy * head;
    const wing = head * 0.58;
    const px = -uy * wing;
    const py = ux * wing;
    const d =
      "M " +
      x1 +
      " " +
      y1 +
      " L " +
      bx +
      " " +
      by +
      " M " +
      x2 +
      " " +
      y2 +
      " L " +
      (bx + px) +
      " " +
      (by + py) +
      " M " +
      x2 +
      " " +
      y2 +
      " L " +
      (bx - px) +
      " " +
      (by - py);
    const p = new fabric.Path(d, {
      fill: "",
      stroke: stroke,
      strokeWidth: sw,
      strokeLineCap: "round",
      strokeUniform: true,
      objectCaching: false,
    });
    p.customType = "planBarraForma";
    p.item_type = "barra_forma";
    p.barraFormaKind = "arrow";
    p.label = "";
    return p;
  }

  function applyPlanBarraFormaIdentity(o, row) {
    const selFv = barrasFormaSelectableFabric();
    const evFv = barrasFormaEventedFabric();
    o.placementId = row.id;
    o.label = String(row.label || "");
    o.item_type = "barra_forma";
    o.customType = "planBarraForma";
    o.set({
      visible: planBarrasLayerVisible,
      evented: evFv,
      selectable: selFv,
      objectCaching: false,
    });
    const m = rowMeta(row);
    if (m.plan_anchor && typeof m.plan_anchor === "object" && Number.isFinite(Number(m.plan_anchor.ix))) {
      o._planAnchor = {
        ix: Number(m.plan_anchor.ix),
        iy: Number(m.plan_anchor.iy),
        sx_n: Number(m.plan_anchor.sx_n) > 0 ? Number(m.plan_anchor.sx_n) : 1,
        sy_n: Number(m.plan_anchor.sy_n) > 0 ? Number(m.plan_anchor.sy_n) : 1,
      };
    }
  }

  function refreshBarraFormaStrokeColor(o) {
    if (!o || o.customType !== "planBarraForma") {
      return;
    }
    if (cableadoStudio && o.cableadoDone) {
      try {
        o.set({ stroke: "#000000" });
      } catch (eStr) {
        /* ignore */
      }
      return;
    }
    const col =
      Number(o.barraId) > 0 && String(o.barraColor || "").trim() !== ""
        ? normalizeBarraColor(o.barraColor)
        : BARRA_FORMA_STROKE;
    try {
      o.set({ stroke: col });
    } catch (eStr2) {
      /* ignore */
    }
  }

  function syncBarraFormaCatalogFromMeta(o, row) {
    const m = rowMeta(row);
    const bid = Number(m.barra_id ?? m.barraId ?? 0);
    o.barraId = bid > 0 ? bid : 0;
    if (!o.barraId) {
      o.barraName = "";
      o.barraCantidadNodos = 0;
      o.barraColor = "";
      o._iconBootstrap = "";
      o._iconSvg = "";
      const cnOk0 = Number(m.cableado_nodos_ok);
      o.barraCableadoNodosOk =
        Number.isFinite(cnOk0) && cnOk0 >= 0 ? Math.floor(cnOk0) : 0;
      hydrateCableadoDoneFromMeta(o, m);
      refreshBarraFormaStrokeColor(o);
      return;
    }
    o.barraName = String(m.barra_name ?? "");
    const nodosRaw = m.cantidad_nodos ?? m.barra_cantidad_nodos;
    const nodosN = Number(nodosRaw);
    o.barraCantidadNodos = Number.isFinite(nodosN) && nodosN >= 0 ? Math.floor(nodosN) : 0;
    const cnOkM = Number(m.cableado_nodos_ok);
    o.barraCableadoNodosOk =
      Number.isFinite(cnOkM) && cnOkM >= 0 ? Math.floor(cnOkM) : 0;
    let col = String(m.barra_color ?? "").trim();
    if (!/^#[0-9A-Fa-f]{6}$/i.test(col)) {
      col = "";
    }
    o._iconBootstrap = String(m.barra_icon_bootstrap ?? "").trim();
    o._iconSvg = String(m.barra_icon_svg ?? "").trim();
    const cat = barraCatalogRow(o.barraId);
    if (cat) {
      if (!o.barraName) {
        o.barraName = String(cat.name || "").trim();
      }
      if (!col && cat.color) {
        col = String(cat.color).trim();
      }
      if (!o._iconBootstrap && cat.icon_bootstrap) {
        o._iconBootstrap = String(cat.icon_bootstrap).trim();
      }
      if (!o._iconSvg && cat.icon_svg) {
        o._iconSvg = String(cat.icon_svg).trim();
      }
    }
    o.barraColor = col ? normalizeBarraColor(col) : normalizeBarraColor(BARRA_FORMA_STROKE);
    if (!String(row.label || "").trim() && o.barraName) {
      o.label = o.barraName;
    }
    hydrateCableadoDoneFromMeta(o, m);
    refreshBarraFormaStrokeColor(o);
  }

  function applyBarraCatalogToFormaShape(o, barraId, cat, nodos) {
    const id = Number(barraId) || 0;
    o.barraId = id;
    o.barraCantidadNodos = nodos;
    const name = cat && cat.name ? String(cat.name).trim() : "Barra";
    o.barraName = name;
    o.label = name;
    let col = "";
    if (cat && cat.color) {
      col = normalizeBarraColor(String(cat.color));
    }
    if (!/^#[0-9A-Fa-f]{6}$/i.test(col)) {
      col = normalizeBarraColor(BARRA_FORMA_STROKE);
    }
    o.barraColor = col;
    o._iconBootstrap = cat && cat.icon_bootstrap ? String(cat.icon_bootstrap).trim() : "";
    o._iconSvg = cat && cat.icon_svg ? String(cat.icon_svg).trim() : "";
    refreshBarraFormaStrokeColor(o);
    try {
      if (o.setCoords) {
        o.setCoords(true);
      }
    } catch (eC) {
      /* ignore */
    }
    canvas.requestRenderAll();
  }

  function openBarraFormaTipoModal(o) {
    pendingBarraFormaAssign = o;
    const modalEl = document.getElementById("modal-barra-forma-tipo");
    const sel = document.getElementById("modal-barra-forma-select");
    const nodosIn = document.getElementById("modal-barra-forma-nodos");
    if (!modalEl || !sel || !nodosIn) {
      pendingBarraFormaAssign = null;
      schedulePlacementsSave();
      return;
    }
    sel.value = "";
    nodosIn.value = "0";
    setStatus("Selecciona el tipo de barra (catálogo) y la cantidad de nodos.");
    if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  }

  function wireBarraFormaTipoModal() {
    const modalEl = document.getElementById("modal-barra-forma-tipo");
    const btnOk = document.getElementById("modal-barra-forma-confirm");
    if (!modalEl || !btnOk || !barrasMode) {
      return;
    }
    modalEl.addEventListener("hidden.bs.modal", function () {
      if (!pendingBarraFormaAssign) {
        return;
      }
      const o = pendingBarraFormaAssign;
      pendingBarraFormaAssign = null;
      try {
        canvas.remove(o);
      } catch (eRm) {
        /* ignore */
      }
      try {
        canvas.discardActiveObject();
      } catch (eD) {
        /* ignore */
      }
      canvas.requestRenderAll();
      bumpPlacementLocalMutation();
      schedulePlacementsSave();
      setStatus("Dibujo cancelado: no se guardó la forma.");
    });
    btnOk.addEventListener("click", function () {
      const sel = document.getElementById("modal-barra-forma-select");
      const nodosIn = document.getElementById("modal-barra-forma-nodos");
      const id = sel ? parseInt(String(sel.value), 10) : 0;
      if (!id) {
        setStatus("Selecciona un tipo de barra del catálogo.");
        return;
      }
      const nodRaw = nodosIn ? parseInt(String(nodosIn.value), 10) : 0;
      const nodosOk = Number.isFinite(nodRaw) && nodRaw >= 0 ? nodRaw : 0;
      const o = pendingBarraFormaAssign;
      pendingBarraFormaAssign = null;
      const cat = barraCatalogRow(id);
      if (
        !o ||
        canvas.getObjects().indexOf(o) < 0
      ) {
        if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
          bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        return;
      }
      applyBarraCatalogToFormaShape(o, id, cat, nodosOk);
      if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
      schedulePlacementsSave();
      const nm = cat && cat.name ? String(cat.name) : "Barra";
      setStatus("Barra: " + nm + " · " + nodosOk + " nodos.");
      syncInspectorFromSelection();
    });
  }

  function barraFormaFromRow(row) {
    function finishBarraFormaHydrate(o) {
      if (o) {
        syncBarraFormaCatalogFromMeta(o, row);
      }
      return o;
    }
    const m = rowMeta(row);
    const kind = String(m.shape_kind || "").toLowerCase();
    const stroke = String(m.stroke || BARRA_FORMA_STROKE);
    const sw = Number(m.stroke_width || m.strokeWidth || BARRA_FORMA_STROKE_WIDTH) || BARRA_FORMA_STROKE_WIDTH;
    let fillStr = m.fill;
    if (fillStr === undefined || fillStr === null || fillStr === "" || fillStr === "transparent") {
      fillStr = "transparent";
    } else {
      fillStr = String(fillStr);
    }
    const geom = placementXYScaleFromRow(row);

    if (kind === "rect" || kind === "square") {
      const w = Number(m.width) > 0 ? Number(m.width) : 48;
      const h = Number(m.height) > 0 ? Number(m.height) : 32;
      const r = new fabric.Rect({
        left: geom.x,
        top: geom.y,
        angle: Number(row.rotation) || 0,
        originX: "center",
        originY: "center",
        width: w,
        height: h,
        scaleX: geom.scaleX,
        scaleY: geom.scaleY,
        fill: fillStr === "transparent" ? "transparent" : fillStr,
        stroke: stroke,
        strokeWidth: sw,
        strokeUniform: true,
        objectCaching: false,
      });
      r.barraFormaKind = kind === "square" ? "square" : "rect";
      applyPlanBarraFormaIdentity(r, row);
      return finishBarraFormaHydrate(r);
    }

    if (kind === "roundrect") {
      const sx = geom.scaleX || 1;
      const sy = geom.scaleY || 1;
      const wTotal = Number(m.width) > 0 ? Number(m.width) : 80;
      const hTotal = Number(m.height) > 0 ? Number(m.height) : 48;
      const wLoc = wTotal / sx;
      const hLoc = hTotal / sy;
      const hasPerCorner =
        m.r_tl !== undefined ||
        m.r_tr !== undefined ||
        m.r_br !== undefined ||
        m.r_bl !== undefined;
      let rtl;
      let rtr;
      let rbr;
      let rbl;
      if (hasPerCorner) {
        const fall = function (v, fb) {
          const n = Number(v);
          return Number.isFinite(n) && n >= 0 ? n : fb;
        };
        const rxDef = Number(m.rx) > 0 ? Number(m.rx) : 12;
        rtl = fall(m.r_tl, rxDef) / sx;
        rtr = fall(m.r_tr, rxDef) / sx;
        rbr = fall(m.r_br, rxDef) / sx;
        rbl = fall(m.r_bl, rxDef) / sx;
      } else {
        const rxM = Number(m.rx) > 0 ? Number(m.rx) : 12;
        const ryM = Number(m.ry) > 0 ? Number(m.ry) : rxM;
        const runi = Math.min(rxM / sx, ryM / sy);
        rtl = rtr = rbr = rbl = runi;
      }
      const r = fabricRoundRectBarraFromCorners(
        geom.x,
        geom.y,
        wLoc,
        hLoc,
        rtl,
        rtr,
        rbr,
        rbl,
        fillStr === "transparent" ? "transparent" : fillStr,
        stroke,
        sw,
        sx,
        sy,
        Number(row.rotation) || 0
      );
      applyPlanBarraFormaIdentity(r, row);
      return finishBarraFormaHydrate(r);
    }

    if (kind === "ellipse" || kind === "circle") {
      const rdx = Number(m.rx) > 0 ? Number(m.rx) : 40;
      const rdy = Number(m.ry) > 0 ? Number(m.ry) : 28;
      const sx = geom.scaleX || 1;
      const sy = geom.scaleY || 1;
      const e = new fabric.Ellipse({
        left: geom.x,
        top: geom.y,
        angle: Number(row.rotation) || 0,
        originX: "center",
        originY: "center",
        rx: rdx / sx,
        ry: rdy / sy,
        scaleX: sx,
        scaleY: sy,
        fill: fillStr === "transparent" ? "transparent" : fillStr,
        stroke: stroke,
        strokeWidth: sw,
        strokeUniform: true,
        objectCaching: false,
      });
      e.barraFormaKind = kind === "circle" ? "circle" : "ellipse";
      applyPlanBarraFormaIdentity(e, row);
      return finishBarraFormaHydrate(e);
    }

    if (kind === "line") {
      const x1 = Number(m.x1);
      const y1 = Number(m.y1);
      const x2 = Number(m.x2);
      const y2 = Number(m.y2);
      const ln = new fabric.Line([x1, y1, x2, y2], {
        stroke: stroke,
        strokeWidth: sw,
        strokeUniform: true,
        strokeLineCap: "round",
        objectCaching: false,
      });
      ln.barraFormaKind = "line";
      applyPlanBarraFormaIdentity(ln, row);
      ln.set({ angle: Number(row.rotation) || 0 });
      return finishBarraFormaHydrate(ln);
    }

    if (kind === "arrow") {
      let pathArr = null;
      try {
        if (typeof m.fabric_path === "string") {
          pathArr = JSON.parse(m.fabric_path);
        } else if (Array.isArray(m.fabric_path)) {
          pathArr = m.fabric_path;
        }
      } catch (eAr) {
        pathArr = null;
      }
      if (pathArr && pathArr.length) {
        let p = null;
        try {
          p = new fabric.Path(pathArr, {
            fill: "",
            stroke: stroke,
            strokeWidth: sw,
            strokeLineCap: "round",
            strokeUniform: true,
            objectCaching: false,
            left: geom.x,
            top: geom.y,
            angle: Number(row.rotation) || 0,
            scaleX: geom.scaleX,
            scaleY: geom.scaleY,
          });
        } catch (ePath) {
          p = null;
        }
        if (p) {
          p.barraFormaKind = "arrow";
          applyPlanBarraFormaIdentity(p, row);
          return finishBarraFormaHydrate(p);
        }
      }
      const ax1 = Number(m.x1);
      const ay1 = Number(m.y1);
      const ax2 = Number(m.x2);
      const ay2 = Number(m.y2);
      const p2 = buildArrowPathObject(ax1, ay1, ax2, ay2, stroke, sw);
      p2.set({
        left: geom.x,
        top: geom.y,
        angle: Number(row.rotation) || 0,
        scaleX: geom.scaleX,
        scaleY: geom.scaleY,
      });
      applyPlanBarraFormaIdentity(p2, row);
      return finishBarraFormaHydrate(p2);
    }

    if (kind === "lshape") {
      const sx = geom.scaleX || 1;
      const sy = geom.scaleY || 1;
      const wTot = Number(m.l_shape_w) > 0 ? Number(m.l_shape_w) : 0;
      const hTot = Number(m.l_shape_h) > 0 ? Number(m.l_shape_h) : 0;
      const tTot = Number(m.l_shape_t) > 0 ? Number(m.l_shape_t) : 0;
      if (wTot > 0 && hTot > 0 && tTot > 0) {
        const wLoc = wTot / sx;
        const hLoc = hTot / sy;
        const tLoc = tTot / Math.min(sx, sy);
        const fillShape =
          fillStr === "transparent" || fillStr === "" ? "transparent" : String(fillStr);
        const p = fabricLShapeBarra(
          geom.x,
          geom.y,
          wLoc,
          hLoc,
          clampLShapeThickness(wLoc, hLoc, tLoc),
          fillShape,
          stroke,
          sw,
          Number(row.rotation) || 0
        );
        applyPlanBarraFormaIdentity(p, row);
        return finishBarraFormaHydrate(p);
      }
      let pathArr = null;
      try {
        if (typeof m.fabric_path === "string") {
          pathArr = JSON.parse(m.fabric_path);
        } else if (Array.isArray(m.fabric_path)) {
          pathArr = m.fabric_path;
        }
      } catch (eSc) {
        pathArr = null;
      }
      if (pathArr && pathArr.length) {
        let p = null;
        try {
          p = new fabric.Path(pathArr, {
            fill:
              fillStr === "transparent" || fillStr === ""
                ? ""
                : fillStr,
            stroke: stroke,
            strokeWidth: sw,
            strokeLineCap: "round",
            strokeUniform: true,
            objectCaching: false,
            left: geom.x,
            top: geom.y,
            angle: Number(row.rotation) || 0,
            scaleX: geom.scaleX,
            scaleY: geom.scaleY,
          });
        } catch (ePath) {
          p = null;
        }
        if (p) {
          p.barraFormaKind = "lshape";
          try {
            const rawW = typeof p.getScaledWidth === "function" ? p.getScaledWidth() : 0;
            const rawH = typeof p.getScaledHeight === "function" ? p.getScaledHeight() : 0;
            if (rawW > 2 && rawH > 2) {
              p.barraLFootprintW = rawW / sx;
              p.barraLFootprintH = rawH / sy;
              p.barraLThicknessPx = clampLShapeThickness(
                p.barraLFootprintW,
                p.barraLFootprintH,
                Math.min(p.barraLFootprintW, p.barraLFootprintH) * 0.24
              );
            }
          } catch (eLeg) {
            /* ignore */
          }
          applyPlanBarraFormaIdentity(p, row);
          return finishBarraFormaHydrate(p);
        }
      }
      return finishBarraFormaHydrate(null);
    }

    if (kind === "semicircle") {
      let pathArr = null;
      try {
        if (typeof m.fabric_path === "string") {
          pathArr = JSON.parse(m.fabric_path);
        } else if (Array.isArray(m.fabric_path)) {
          pathArr = m.fabric_path;
        }
      } catch (eSc2) {
        pathArr = null;
      }
      if (pathArr && pathArr.length) {
        let p = null;
        try {
          p = new fabric.Path(pathArr, {
            fill:
              fillStr === "transparent" || fillStr === ""
                ? ""
                : fillStr,
            stroke: stroke,
            strokeWidth: sw,
            strokeLineCap: "round",
            strokeUniform: true,
            objectCaching: false,
            left: geom.x,
            top: geom.y,
            angle: Number(row.rotation) || 0,
            scaleX: geom.scaleX,
            scaleY: geom.scaleY,
          });
        } catch (ePath2) {
          p = null;
        }
        if (p) {
          p.barraFormaKind = "semicircle";
          applyPlanBarraFormaIdentity(p, row);
          return finishBarraFormaHydrate(p);
        }
      }
      return finishBarraFormaHydrate(null);
    }

    if (kind === "polygon" || kind === "star") {
      const rawPts = Array.isArray(m.points_canvas) ? m.points_canvas : [];
      const canvasPts = rawPts
        .map(function (p) {
          return { x: Number(p.x) || 0, y: Number(p.y) || 0 };
        })
        .filter(function (p) {
          return Number.isFinite(p.x) && Number.isFinite(p.y);
        });
      if (canvasPts.length < 3) {
        return finishBarraFormaHydrate(null);
      }
      let sx = 0;
      let sy = 0;
      canvasPts.forEach(function (p) {
        sx += p.x;
        sy += p.y;
      });
      const cx = sx / canvasPts.length;
      const cy = sy / canvasPts.length;
      const rel = canvasPts.map(function (p) {
        return { x: p.x - cx, y: p.y - cy };
      });
      const poly = new fabric.Polygon(rel, {
        left: cx,
        top: cy,
        originX: "center",
        originY: "center",
        angle: Number(row.rotation) || 0,
        scaleX: geom.scaleX,
        scaleY: geom.scaleY,
        fill: fillStr === "transparent" ? "" : fillStr,
        stroke: stroke,
        strokeWidth: sw,
        strokeUniform: true,
        objectCaching: false,
      });
      poly.barraFormaKind = kind;
      applyPlanBarraFormaIdentity(poly, row);
      return finishBarraFormaHydrate(poly);
    }

    return finishBarraFormaHydrate(null);
  }

  function barraFormaMetaFromObject(o) {
    const sc = metaScaleXYForPersist(o);
    const k = String(o.barraFormaKind || "rect").toLowerCase();
    const meta = {
      shape_kind: k,
      stroke: String(o.stroke || BARRA_FORMA_STROKE),
      stroke_width: Number(o.strokeWidth || BARRA_FORMA_STROKE_WIDTH) || BARRA_FORMA_STROKE_WIDTH,
      fill:
        o.fill === undefined || o.fill === null || o.fill === ""
          ? "transparent"
          : String(o.fill),
      scaleX: sc.scaleX,
      scaleY: sc.scaleY,
    };
    if (k === "rect" || k === "square") {
      meta.width = Math.abs(Number(o.width) || 0) * Math.abs(Number(o.scaleX) || 1);
      meta.height = Math.abs(Number(o.height) || 0) * Math.abs(Number(o.scaleY) || 1);
    } else if (k === "roundrect") {
      const sx = Math.abs(Number(o.scaleX) || 1);
      const sy = Math.abs(Number(o.scaleY) || 1);
      const wLoc = Number(o.barraRoundRectW);
      const hLoc = Number(o.barraRoundRectH);
      if (Number.isFinite(wLoc) && wLoc > 0 && Number.isFinite(hLoc) && hLoc > 0) {
        meta.width = Math.abs(wLoc) * sx;
        meta.height = Math.abs(hLoc) * sy;
      } else {
        meta.width = Math.abs(Number(o.width) || 0) * sx;
        meta.height = Math.abs(Number(o.height) || 0) * sy;
      }
      meta.r_tl = Math.abs(Number(o.barraCornerRTL) || 0) * sx;
      meta.r_tr = Math.abs(Number(o.barraCornerRTR) || 0) * sx;
      meta.r_br = Math.abs(Number(o.barraCornerRBR) || 0) * sx;
      meta.r_bl = Math.abs(Number(o.barraCornerRBL) || 0) * sx;
      meta.rx = (meta.r_tl + meta.r_tr + meta.r_br + meta.r_bl) / 4;
      meta.ry = meta.rx;
    } else if (k === "ellipse" || k === "circle") {
      meta.rx = Math.abs(Number(o.rx) || 0) * Math.abs(Number(o.scaleX) || 1);
      meta.ry = Math.abs(Number(o.ry) || 0) * Math.abs(Number(o.scaleY) || 1);
    } else if (k === "line") {
      const e = lineEndpointsInCanvas(o);
      if (e) {
        meta.x1 = e.x1;
        meta.y1 = e.y1;
        meta.x2 = e.x2;
        meta.y2 = e.y2;
      }
    } else if (k === "lshape") {
      const sx = Math.abs(Number(o.scaleX) || 1);
      const sy = Math.abs(Number(o.scaleY) || 1);
      const wLoc = Number(o.barraLFootprintW);
      const hLoc = Number(o.barraLFootprintH);
      const tLoc = Number(o.barraLThicknessPx);
      if (Number.isFinite(wLoc) && wLoc > 0 && Number.isFinite(hLoc) && hLoc > 0 && Number.isFinite(tLoc) && tLoc > 0) {
        meta.l_shape_w = Math.abs(wLoc) * sx;
        meta.l_shape_h = Math.abs(hLoc) * sy;
        meta.l_shape_t = Math.abs(tLoc) * Math.min(sx, sy);
      }
      try {
        meta.fabric_path = JSON.stringify(o.path || []);
      } catch (eFp) {
        meta.fabric_path = "[]";
      }
    } else if (k === "arrow" || k === "semicircle") {
      try {
        meta.fabric_path = JSON.stringify(o.path || []);
      } catch (eFp2) {
        meta.fabric_path = "[]";
      }
    } else if (k === "polygon" || k === "star") {
      meta.points_canvas = polygonPointsInCanvas(o);
    }
    const cokF = Number(o.barraCableadoNodosOk);
    if (Number.isFinite(cokF) && cokF >= 0) {
      meta.cableado_nodos_ok = Math.floor(cokF);
    }
    const bid = Number(o.barraId);
    if (bid > 0) {
      meta.barra_id = bid;
      meta.barra_name = String(o.barraName || "");
      meta.barra_color = normalizeBarraColor(o.barraColor || BARRA_FORMA_STROKE);
      meta.cantidad_nodos =
        Number(o.barraCantidadNodos) >= 0 ? Math.floor(Number(o.barraCantidadNodos)) : 0;
      meta.barra_icon_bootstrap = String(o._iconBootstrap || "");
      meta.barra_icon_svg = metaIconSvgForPersist(o._iconSvg);
    }
    appendCableadoDoneMetaTo(meta, o);
    return meta;
  }

  function commitBarraFormaObject(o) {
    o.customType = "planBarraForma";
    o.item_type = "barra_forma";
    o.label = o.label || "";
    o.barraId = 0;
    o.barraName = "";
    o.barraColor = "";
    o.barraCantidadNodos = 0;
    o.barraCableadoNodosOk = 0;
    o.cableadoDone = false;
    o.cableadoDoneById = null;
    o.cableadoDoneByName = "";
    o.cableadoDoneByUsername = "";
    o.cableadoDoneAt = "";
    o._iconBootstrap = "";
    o._iconSvg = "";
    const selFv = barrasFormaSelectableFabric();
    const evFv = barrasFormaEventedFabric();
    o.set({
      visible: planBarrasLayerVisible,
      evented: evFv,
      selectable: selFv,
    });
    canvas.add(o);
    canvas.setActiveObject(o);
    canvas.requestRenderAll();
    bumpPlacementLocalMutation();
    /* Historial: registra creación para poder revertirla con Ctrl/Cmd+Z. */
    if (barrasMode) {
      pushBarrasHistory({
        type: "create",
        payload: { obj: o, snapshot: snapshotBarrasObject(o) },
      });
    }
    const catList = cfg.barrasCatalog || [];
    if (barrasMode && catList.length > 0) {
      openBarraFormaTipoModal(o);
    } else {
      if (barrasMode && catList.length === 0) {
        setStatus(
          "Forma creada. Añade tipos en Configuración → Barras para poder clasificarlas al dibujar."
        );
      }
      schedulePlacementsSave();
    }
  }

  function updateBarrasShapeDrag(opt) {
    if (!barrasShapeDrag || !barrasMode) {
      return;
    }
    const ptr = canvas.getPointer(opt.e);
    const x0 = barrasShapeDrag.x0;
    const y0 = barrasShapeDrag.y0;
    const k = barrasShapeDrag.kind;
    removeBarrasShapePreview();
    const B = barrasDragBounds(x0, y0, ptr);
    const previewFill = "rgba(37,99,235,0.08)";
    let pv = null;
    if (k === "square") {
      const s = Math.max(Math.min(B.w, B.h), 1);
      pv = new fabric.Rect({
        left: B.cx,
        top: B.cy,
        originX: "center",
        originY: "center",
        width: s,
        height: s,
        fill: previewFill,
        stroke: BARRA_FORMA_STROKE,
        strokeWidth: BARRA_FORMA_STROKE_WIDTH,
        strokeUniform: true,
        selectable: false,
        evented: false,
        objectCaching: false,
      });
    } else if (k === "roundrect") {
      const w = Math.max(B.w, 1);
      const h = Math.max(B.h, 1);
      const rr = Math.min(18, w / 5, h / 5);
      pv = fabricRoundRectBarraFromCorners(
        B.cx,
        B.cy,
        w,
        h,
        rr,
        rr,
        rr,
        rr,
        previewFill,
        BARRA_FORMA_STROKE,
        BARRA_FORMA_STROKE_WIDTH,
        1,
        1,
        0
      );
      pv.set({ selectable: false, evented: false });
    } else if (k === "circle") {
      const rad = Math.max(Math.min(B.w, B.h) / 2, 1);
      pv = new fabric.Ellipse({
        left: B.cx,
        top: B.cy,
        originX: "center",
        originY: "center",
        rx: rad,
        ry: rad,
        fill: previewFill,
        stroke: BARRA_FORMA_STROKE,
        strokeWidth: BARRA_FORMA_STROKE_WIDTH,
        strokeUniform: true,
        selectable: false,
        evented: false,
        objectCaching: false,
      });
    } else if (k === "semicircle") {
      pv = fabricBarraPathFromSvgD(
        semicircleSvgPathAbsolute(B.left, B.top, B.w, B.h),
        "semicircle",
        BARRA_FORMA_STROKE,
        BARRA_FORMA_STROKE_WIDTH
      );
      pv.set({ fill: previewFill });
    } else if (k === "lshape") {
      const w = Math.max(B.w, 1);
      const h = Math.max(B.h, 1);
      const t = clampLShapeThickness(w, h, Math.max(10, Math.min(w, h) * 0.24));
      pv = fabricLShapeBarra(
        B.cx,
        B.cy,
        w,
        h,
        t,
        previewFill,
        BARRA_FORMA_STROKE,
        BARRA_FORMA_STROKE_WIDTH,
        0
      );
      pv.set({ selectable: false, evented: false });
    }
    if (pv) {
      pv.customType = "barraFormaPreview";
      barrasShapePreview = pv;
      canvas.add(pv);
    }
    canvas.requestRenderAll();
  }

  function finishBarrasShapeDrag(opt) {
    if (!barrasShapeDrag || !barrasMode) {
      return;
    }
    const ptr = canvas.getPointer(opt.e);
    const x0 = barrasShapeDrag.x0;
    const y0 = barrasShapeDrag.y0;
    const k = barrasShapeDrag.kind;
    barrasShapeDrag = null;
    removeBarrasShapePreview();
    const dist = Math.hypot(ptr.x - x0, ptr.y - y0);
    if (dist < 4) {
      setStatus("Arrastra un poco más para crear la forma.");
      return;
    }
    const B = barrasDragBounds(x0, y0, ptr);
    if (B.w < 4 || B.h < 4) {
      setStatus("Arrastra un poco más para crear la forma.");
      return;
    }

    if (k === "square") {
      const s = Math.max(Math.min(B.w, B.h), 4);
      const r = new fabric.Rect({
        left: B.cx,
        top: B.cy,
        originX: "center",
        originY: "center",
        width: s,
        height: s,
        fill: "transparent",
        stroke: BARRA_FORMA_STROKE,
        strokeWidth: BARRA_FORMA_STROKE_WIDTH,
        strokeUniform: true,
        objectCaching: false,
      });
      r.barraFormaKind = "square";
      commitBarraFormaObject(r);
      return;
    }
    if (k === "roundrect") {
      const w = Math.max(B.w, 4);
      const h = Math.max(B.h, 4);
      const rr = Math.min(18, w / 5, h / 5);
      const r = fabricRoundRectBarraFromCorners(
        B.cx,
        B.cy,
        w,
        h,
        rr,
        rr,
        rr,
        rr,
        "transparent",
        BARRA_FORMA_STROKE,
        BARRA_FORMA_STROKE_WIDTH,
        1,
        1,
        0
      );
      commitBarraFormaObject(r);
      return;
    }
    if (k === "circle") {
      const rad = Math.max(Math.min(B.w, B.h) / 2, 2);
      const el = new fabric.Ellipse({
        left: B.cx,
        top: B.cy,
        originX: "center",
        originY: "center",
        rx: rad,
        ry: rad,
        fill: "transparent",
        stroke: BARRA_FORMA_STROKE,
        strokeWidth: BARRA_FORMA_STROKE_WIDTH,
        strokeUniform: true,
        objectCaching: false,
      });
      el.barraFormaKind = "circle";
      commitBarraFormaObject(el);
      return;
    }
    if (k === "semicircle") {
      const d = semicircleSvgPathAbsolute(B.left, B.top, B.w, B.h);
      const p = fabricBarraPathFromSvgD(d, "semicircle", BARRA_FORMA_STROKE, BARRA_FORMA_STROKE_WIDTH);
      commitBarraFormaObject(p);
      return;
    }
    if (k === "lshape") {
      const w = Math.max(B.w, 4);
      const h = Math.max(B.h, 4);
      const t = clampLShapeThickness(w, h, Math.max(10, Math.min(w, h) * 0.24));
      const p = fabricLShapeBarra(
        B.cx,
        B.cy,
        w,
        h,
        t,
        "transparent",
        BARRA_FORMA_STROKE,
        BARRA_FORMA_STROKE_WIDTH,
        0
      );
      commitBarraFormaObject(p);
    }
  }

  function placementFromRow(row) {
    const t = String(row.item_type || "").toLowerCase();
    if (t === "barra") {
      return barraGroupFromRow(row);
    }
    if (t === "barra_forma") {
      return barraFormaFromRow(row);
    }
    if (t === "material_ducteria") {
      return materialDucteriaGroupFromRow(row);
    }
    if (t === "material_ducteria_forma") {
      return materialDucteriaFormaFromRow(row);
    }
    if (t === "equipo_instalacion") {
      return equipoInstalacionGroupFromRow(row);
    }
    if (t === "equipo") {
      return equipoGroupFromRow(row);
    }
    return markerGroupFromRow(row);
  }

  function markerGroupFromRow(row) {
    const { c1, c2 } = metaCounts(row);
    const title = String(row.label || "Zona");

    const ring = new fabric.Circle({
      radius: 16,
      fill: "rgba(0,0,0,0)",
      stroke: "#2b8cff",
      strokeWidth: 5,
      left: 0,
      top: 0,
      originX: "center",
      originY: "center",
      selectable: false,
      evented: false,
    });
    const hole = new fabric.Circle({
      radius: 8,
      fill: "#ffffff",
      stroke: "#2b8cff",
      strokeWidth: 2,
      left: 0,
      top: 0,
      originX: "center",
      originY: "center",
      selectable: false,
      evented: false,
    });
    const boxW = 130;
    const boxH = 48;
    const bg = new fabric.Rect({
      left: -boxW / 2,
      top: 18,
      width: boxW,
      height: boxH,
      fill: "#111318",
      stroke: "#2e3440",
      strokeWidth: 1,
      rx: 4,
      ry: 4,
      selectable: false,
      evented: false,
    });
    const lbl = new fabric.Text(title, {
      left: -boxW / 2 + 6,
      top: 22,
      fontSize: 11,
      fill: "#f1f5f9",
      fontFamily: "system-ui,-apple-system,sans-serif",
      fontWeight: "600",
      selectable: false,
      evented: false,
    });
    const pillW = 30;
    const pillH = 16;
    const py = 42;
    const px = -boxW / 2 + 6;
    const pill1 = new fabric.Rect({
      left: px,
      top: py,
      width: pillW,
      height: pillH,
      fill: "#0f0f10",
      rx: 3,
      ry: 3,
      selectable: false,
      evented: false,
    });
    const pill2 = new fabric.Rect({
      left: px + pillW + 5,
      top: py,
      width: pillW,
      height: pillH,
      fill: "#334155",
      rx: 3,
      ry: 3,
      selectable: false,
      evented: false,
    });
    const t1 = new fabric.Text(String(c1), {
      left: px + pillW / 2,
      top: py + pillH / 2,
      fontSize: 10,
      fill: "#fff",
      originX: "center",
      originY: "center",
      fontWeight: "700",
      selectable: false,
      evented: false,
    });
    const t2 = new fabric.Text(String(c2), {
      left: px + pillW + 5 + pillW / 2,
      top: py + pillH / 2,
      fontSize: 10,
      fill: "#fff",
      originX: "center",
      originY: "center",
      fontWeight: "700",
      selectable: false,
      evented: false,
    });

    const posM = placementXYFromRow(row);
    const g = new fabric.Group([ring, hole, bg, lbl, pill1, pill2, t1, t2], {
      left: posM.x,
      top: posM.y,
      angle: Number(row.rotation) || 0,
      originX: "center",
      originY: "center",
      subTargetCheck: false,
      lockRotation: false,
      lockScalingX: true,
      lockScalingY: true,
      hasRotatingPoint: true,
      selectable: !ductStudio && !cableadoStudio,
      evented: !ductStudio && !cableadoStudio,
    });
    g.customType = "planMarker";
    g.item_type = row.item_type || "zona";
    g.label = title;
    g.metaCount1 = c1;
    g.metaCount2 = c2;
    g.placementId = row.id;
    g._markLbl = lbl;
    g._markT1 = t1;
    g._markT2 = t2;
    const mMr = rowMeta(row);
    if (mMr.plan_anchor && typeof mMr.plan_anchor === "object" && Number.isFinite(Number(mMr.plan_anchor.ix))) {
      g._planAnchor = {
        ix: Number(mMr.plan_anchor.ix),
        iy: Number(mMr.plan_anchor.iy),
        sx_n: Number(mMr.plan_anchor.sx_n) > 0 ? Number(mMr.plan_anchor.sx_n) : 1,
        sy_n: Number(mMr.plan_anchor.sy_n) > 0 ? Number(mMr.plan_anchor.sy_n) : 1,
      };
    }
    return g;
  }

  function refreshMarkerVisual(g) {
    if (!g || g.customType !== "planMarker") return;
    const keepMk = saveFabricGroupCanvasTransform(g);
    if (g._markLbl) g._markLbl.set("text", g.label || "Zona");
    if (g._markT1) g._markT1.set("text", String(g.metaCount1 ?? 0));
    if (g._markT2) g._markT2.set("text", String(g.metaCount2 ?? 0));
    if (typeof g.addWithUpdate === "function") {
      g.addWithUpdate();
    }
    restoreFabricGroupTransformAfterLayout(g, keepMk);
    canvas.requestRenderAll();
  }

  function setEmptyVisible(visible) {
    if (!emptyEl) return;
    emptyEl.style.display = visible ? "flex" : "none";
  }

  function setPlacementsSelectable(on) {
    if (cableadoStudio) {
      canvas.getObjects().forEach(function (o) {
        if (o.customType === "planMarker") {
          o.set({ selectable: false, evented: false });
        } else if (o.customType === "planBarra") {
          const show = planBarrasLayerVisible;
          const canInteract = !!show && !planEditorReadOnly && !planCableadoVisorReadOnly;
          o.set({
            selectable: canInteract,
            evented: canInteract,
            visible: show,
            lockMovementX: true,
            lockMovementY: true,
            lockRotation: true,
            lockScalingX: true,
            lockScalingY: true,
            lockSkewingX: true,
            lockSkewingY: true,
            hasControls: false,
            hasBorders: !!show,
          });
        } else if (o.customType === "planBarraForma") {
          const show = planBarrasLayerVisible;
          const canInteractForma = !!show && !planEditorReadOnly && !planCableadoVisorReadOnly;
          o.set({
            selectable: canInteractForma,
            evented: canInteractForma,
            visible: show,
            lockMovementX: true,
            lockMovementY: true,
            lockRotation: true,
            lockScalingX: true,
            lockScalingY: true,
            lockSkewingX: true,
            lockSkewingY: true,
            hasControls: false,
            hasBorders: !!show,
          });
        } else if (o.customType === "planEquipo") {
          const show = o.isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible;
          const canClick = !!show && !planEditorReadOnly && !planCableadoVisorReadOnly;
          o.set({
            selectable: canClick,
            evented: canClick,
            visible: show,
            lockMovementX: true,
            lockMovementY: true,
            lockRotation: true,
            lockScalingX: true,
            lockScalingY: true,
            lockSkewingX: true,
            lockSkewingY: true,
            hasControls: false,
            hasBorders: false,
          });
        } else if (o.customType === "planEquipoInstalacion") {
          const showI = planInstOrCctvLayerVisibleForObject(o);
          const canClick = !!o.isCctvPlacement && showI && !planEditorReadOnly && !planCableadoVisorReadOnly;
          o.set({
            selectable: canClick,
            evented: canClick,
            visible: showI,
            lockMovementX: true,
            lockMovementY: true,
            lockRotation: true,
            lockScalingX: true,
            lockScalingY: true,
            lockSkewingX: true,
            lockSkewingY: true,
            hasControls: false,
            hasBorders: false,
          });
        } else if (o.customType === "planMaterialDucteria" || o.customType === "planMaterialDucteriaForma") {
          const showM = materialDucteriaEffectiveVisible();
          o.set({ selectable: false, evented: false, visible: showM });
        }
      });
      applyBarrasModuleEquipoViewOnly();
      return;
    }
    if (ductStudio) {
      canvas.getObjects().forEach(function (o) {
        if (o.customType === "planMarker") {
          o.set({ selectable: false, evented: false });
        } else if (o.customType === "planBarra") {
          const show = planBarrasLayerVisible;
          const allow = !!show;
          o.set({ selectable: allow, evented: allow, visible: show });
          if (allow) {
            applyBarraNodosOnlyLocks(o);
          }
        } else if (o.customType === "planBarraForma") {
          const show = planBarrasLayerVisible;
          const allow = !!show;
          o.set({ selectable: allow, evented: allow, visible: show });
          if (allow) {
            applyBarraNodosOnlyLocks(o);
          }
        } else if (o.customType === "planEquipo") {
          const show = o.isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible;
          o.set({ selectable: false, evented: false, visible: show });
        } else if (o.customType === "planEquipoInstalacion") {
          const showI = planInstOrCctvLayerVisibleForObject(o);
          o.set({ selectable: on && showI, evented: on && showI, visible: showI });
        } else if (o.customType === "planMaterialDucteria" || o.customType === "planMaterialDucteriaForma") {
          const showM = materialDucteriaEffectiveVisible();
          o.set({ selectable: on && showM, evented: on && showM, visible: showM });
        }
      });
      applyBarrasModuleEquipoViewOnly();
      return;
    }
    canvas.getObjects().forEach(function (o) {
      if (o.customType === "planMarker") {
        o.set({ selectable: on, evented: true });
      } else if (o.customType === "planBarra") {
        const allowBarra =
          on && planBarrasLayerVisible && !barraEsSoloVistaEnPlano();
        o.set({ selectable: allowBarra, evented: allowBarra });
        if (allowBarra) {
          applyBarraNodosOnlyLocks(o);
        }
      } else if (o.customType === "planBarraForma") {
        const allowHit =
          on && planBarrasLayerVisible && !barraEsSoloVistaEnPlano();
        const selFv = barrasFormaSelectableFabric();
        const evFv = barrasFormaEventedFabric();
        o.set({
          selectable: allowHit && selFv,
          evented: allowHit && evFv,
        });
        if (allowHit && selFv) {
          applyBarraNodosOnlyLocks(o);
        }
      } else if (o.customType === "planEquipo") {
        const allowEq =
          on &&
          (o.isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible);
        o.set({ selectable: allowEq, evented: allowEq });
      } else if (o.customType === "planEquipoInstalacion") {
        const visI = planInstOrCctvLayerVisibleForObject(o);
        const allowI = on && visI;
        o.set({ selectable: allowI, evented: allowI, visible: visI });
      } else if (o.customType === "planMaterialDucteria" || o.customType === "planMaterialDucteriaForma") {
        const showM = materialDucteriaEffectiveVisible();
        const allowM = on && showM;
        o.set({ selectable: allowM, evented: allowM, visible: showM });
      }
    });
    applyBarrasModuleEquipoViewOnly();
    if (inventoryMode) {
      applyInventoryPlacementInteractionLocks();
    }
  }

  /** Modo ductería: bloquea lo no editable; modo cableado: todo el plano bloqueado. */
  function finalizeDuctStudioAfterPlacementSync() {
    if (!ductStudio && !cableadoStudio) {
      return;
    }
    canvas.getObjects().forEach(function (o) {
      if (!isPlanPlacementObject(o)) {
        return;
      }
      if (
        ductStudio &&
        !cableadoStudio &&
        (o.customType === "planMaterialDucteria" ||
          o.customType === "planMaterialDucteriaForma")
      ) {
        return;
      }
      /* En ductería‑cableado los equipos de instalación (CCTV/red/WiFi) permanecen
         seleccionables para poder borrarlos, pero quedan inmóviles para que no
         se arrastren por error mientras se dibujan ductos. */
      o.set({
        lockMovementX: true,
        lockMovementY: true,
        lockRotation: true,
        lockScalingX: true,
        lockScalingY: true,
        lockSkewingX: true,
        lockSkewingY: true,
        hasControls: false,
        hasBorders: false,
      });
      try {
        if (typeof o.setControlsVisibility === "function") {
          o.setControlsVisibility({
            mt: false,
            mb: false,
            ml: false,
            mr: false,
            bl: false,
            br: false,
            tl: false,
            tr: false,
            mtr: false,
          });
        }
      } catch (eVis) {
        /* ignore */
      }
      if (o.setCoords) {
        o.setCoords(true);
      }
    });
    canvas.discardActiveObject();
    hideInspector();
    applyToolMode();
  }

  function updateBarrasShapeToolbarUI() {
    if (!barrasMode) {
      return;
    }
    document.querySelectorAll("[data-barras-shape]").forEach(function (btn) {
      const k = btn.getAttribute("data-barras-shape");
      btn.classList.toggle("plan-tool--shape-active", k === barrasDrawKind);
    });
  }

  function applyToolMode() {
    const isPan = tool === "pan";
    canvas.selection = !isPan;
    const shapeCross =
      (barrasMode && barrasDrawKind && tool === "select") ||
      (ductStudio && ductFormaDrawKind && tool === "select");
    canvas.defaultCursor = isPan ? "grab" : shapeCross ? "crosshair" : "default";
    setPlacementsSelectable(!isPan);
    document.querySelectorAll("[data-plan-tool]").forEach(function (btn) {
      btn.classList.toggle("plan-tool--active", btn.getAttribute("data-plan-tool") === tool);
    });
    updateBarrasShapeToolbarUI();
    updateDuctFormaShapeToolbarUI();
    const active = canvas.getActiveObject();
    if (isPan && active) canvas.discardActiveObject().requestRenderAll();
  }

  /**
   * Pose en coords. de lienzo desde la matriz global (coherente con lo dibujado).
   * En grupos de equipo/CCTV, tras addWithUpdate() e ícono SVG asíncrono, o.angle puede no coincidir con la matriz.
   */
  function placementCanvasPoseFromMatrix(o) {
    if (typeof fabric === "undefined" || !fabric.util || typeof fabric.util.qrDecompose !== "function") {
      return null;
    }
    if (!o || typeof o.calcTransformMatrix !== "function") {
      return null;
    }
    try {
      const m = o.calcTransformMatrix(false);
      const q = fabric.util.qrDecompose(m);
      const ang = Number(q.angle);
      return {
        pos_x: Number(q.translateX) || 0,
        pos_y: Number(q.translateY) || 0,
        rotation: Number.isFinite(ang) ? ang : 0,
      };
    } catch (eMx) {
      return null;
    }
  }

  /**
   * Ángulo para inspector/reflow.
   * Grupo raíz del plano: solo o.angle — qrDecompose puede discrepar con originY top + ícono SVG.
   * Hijo de otro objeto (p. ej. ActiveSelection): matriz.
   */
  function planObjectRotationForReadout(o) {
    if (!o) {
      return 0;
    }
    const isTopPlanGroup =
      isPlanPlacementObject(o) && String(o.type || "").toLowerCase() === "group" && !o.group;
    if (isTopPlanGroup) {
      const ra = Number(o.angle);
      return Number.isFinite(ra) ? ra : 0;
    }
    if (o.group) {
      const fromMatrix = placementCanvasPoseFromMatrix(o);
      if (fromMatrix && Number.isFinite(fromMatrix.rotation)) {
        return fromMatrix.rotation;
      }
    }
    const ra = Number(o.angle);
    return Number.isFinite(ra) ? ra : 0;
  }

  /**
   * Centro y ángulo en coordenadas de lienzo (no relativas al padre).
   * Dentro de ActiveSelection u objeto hijo: matriz + qrDecompose (left/top relativos al padre).
   * Grupo de primer nivel: posición = siempre o.left/o.top (ancla Fabric con originX/Y); NO usar translate
   * de qrDecompose para pos — no coincide con left/top si origin ≠ center/center y provoca saltos al guardar.
   * Rotación en grupo raíz: solo o.angle (grados Fabric). No usar qrDecompose.angle aquí: con
   * originY top e ícono dentro del grupo la descomposición no coincide con el ángulo que guarda Fabric.
   */
  function placementPersistPose(o) {
    if (!o) {
      return { pos_x: 0, pos_y: 0, rotation: 0 };
    }

    const isTopPlanGroup =
      isPlanPlacementObject(o) && String(o.type || "").toLowerCase() === "group" && !o.group;

    if (isTopPlanGroup) {
      const ra = Number(o.angle);
      return {
        pos_x: Number(o.left) || 0,
        pos_y: Number(o.top) || 0,
        rotation: Number.isFinite(ra) ? ra : 0,
      };
    }

    if (o.group) {
      const fromMatrix = placementCanvasPoseFromMatrix(o);
      if (fromMatrix) {
        return fromMatrix;
      }
      return {
        pos_x: Number(o.left) || 0,
        pos_y: Number(o.top) || 0,
        rotation: Number(o.angle) || 0,
      };
    }

    const ra = Number(o.angle);
    return {
      pos_x: Number(o.left) || 0,
      pos_y: Number(o.top) || 0,
      rotation: Number.isFinite(ra) ? ra : 0,
    };
  }

  function metaScaleXYForPersist(o) {
    const isTopPlanGroup =
      isPlanPlacementObject(o) && String(o.type || "").toLowerCase() === "group" && !o.group;
    if (
      isTopPlanGroup &&
      typeof fabric !== "undefined" &&
      fabric.util &&
      typeof fabric.util.qrDecompose === "function" &&
      typeof o.calcTransformMatrix === "function"
    ) {
      try {
        const q = fabric.util.qrDecompose(o.calcTransformMatrix(false));
        const sxM = Math.abs(Number(q.scaleX));
        const syM = Math.abs(Number(q.scaleY));
        if (sxM > 0 && syM > 0 && Number.isFinite(sxM) && Number.isFinite(syM)) {
          return { scaleX: sxM, scaleY: syM };
        }
      } catch (eMx) {
        /* continuar con scaleX/Y del objeto */
      }
    }

    let sx = typeof o.scaleX === "number" && o.scaleX > 0 ? o.scaleX : 1;
    let sy = typeof o.scaleY === "number" && o.scaleY > 0 ? o.scaleY : 1;
    if (o.group && typeof o.getObjectScaling === "function") {
      try {
        const t = o.getObjectScaling();
        if (t && typeof t.scaleX === "number" && t.scaleX > 0) {
          sx = t.scaleX;
        }
        if (t && typeof t.scaleY === "number" && t.scaleY > 0) {
          sy = t.scaleY;
        }
      } catch (e3) {
        /* usar scaleX/Y locales */
      }
    }
    return { scaleX: sx, scaleY: sy };
  }

  /**
   * Piezas del plano visibles en el lienzo. Con selección múltiple, Fabric las quita de getObjects()
   * y las mete en un activeSelection: hay que leerlas ahí o el guardado manda [] y el servidor borra todo.
   */
  function collectPlanPlacementsFromCanvasInOrder() {
    const out = [];
    const seen = new Set();
    function pushObj(ob) {
      if (!ob || seen.has(ob) || !isPlanPlacementObject(ob)) {
        return;
      }
      seen.add(ob);
      out.push(ob);
    }
    canvas.getObjects().forEach(function (o) {
      if (!o) return;
      if (isFabricActiveSelection(o)) {
        o.getObjects().forEach(pushObj);
        return;
      }
      pushObj(o);
    });
    return out;
  }

  function syncCoordsBeforePlacementSerialize() {
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      if (o.setCoords) {
        o.setCoords(true);
      }
    });
    const act = canvas.getActiveObject();
    if (act && isFabricActiveSelection(act) && typeof act.forEachObject === "function") {
      act.forEachObject(function (child) {
        if (child && child.setCoords) {
          child.setCoords(true);
        }
      });
      if (act.setCoords) {
        act.setCoords();
      }
    }
  }

  function serialize() {
    syncCoordsBeforePlacementSerialize();
    const out = [];
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      if (o.customType === "planMarker") {
        const pose = placementPersistPose(o);
        const metaMk = {
          count1: Number(o.metaCount1) || 0,
          count2: Number(o.metaCount2) || 0,
        };
        const paMk = planAnchorPayloadFromObject(o);
        if (paMk) {
          metaMk.plan_anchor = paMk;
        }
        out.push({
          item_type: o.item_type || "zona",
          label: o.label || "",
          pos_x: pose.pos_x,
          pos_y: pose.pos_y,
          rotation: pose.rotation,
          meta: metaMk,
        });
      } else if (o.customType === "planBarra") {
        const poseB = placementPersistPose(o);
        const scB = metaScaleXYForPersist(o);
        const metaBr = {
          barra_id: Number(o.barraId) || 0,
          barra_name: String(o.barraName || ""),
          barra_color: normalizeBarraColor(o.barraColor),
          barra_icon_bootstrap: String(o._iconBootstrap || ""),
          barra_icon_svg: metaIconSvgForPersist(o._iconSvg),
          cantidad_nodos: Number(o.barraCantidadNodos) >= 0 ? Math.floor(Number(o.barraCantidadNodos)) : 0,
          scaleX: scB.scaleX,
          scaleY: scB.scaleY,
        };
        const brCok = Number(o.barraCableadoNodosOk);
        if (Number.isFinite(brCok) && brCok >= 0) {
          metaBr.cableado_nodos_ok = Math.floor(brCok);
        }
        const paBr = planAnchorPayloadFromObject(o);
        if (paBr) {
          metaBr.plan_anchor = paBr;
        }
        appendCableadoDoneMetaTo(metaBr, o);
        out.push({
          item_type: "barra",
          label: o.label || "",
          pos_x: poseB.pos_x,
          pos_y: poseB.pos_y,
          rotation: poseB.rotation,
          meta: metaBr,
        });
      } else if (o.customType === "planBarraForma") {
        const poseBf = placementPersistPose(o);
        const metaBf = barraFormaMetaFromObject(o);
        const paBf = planAnchorPayloadFromObject(o);
        if (paBf) {
          metaBf.plan_anchor = paBf;
        }
        out.push({
          item_type: "barra_forma",
          label: o.label || "",
          pos_x: poseBf.pos_x,
          pos_y: poseBf.pos_y,
          rotation: poseBf.rotation,
          meta: metaBf,
        });
      } else if (o.customType === "planEquipo") {
        const poseE = placementPersistPose(o);
        const scE = metaScaleXYForPersist(o);
        const metaEq = {
          equipo_id: Number(o.equipoId) || 0,
          equipo_name: String(o.equipoName || ""),
          equipo_icon_bootstrap: String(o._iconBootstrap || ""),
          equipo_icon_svg: metaIconSvgForPersist(o._iconSvg),
          equipo_is_repetidor: o.isRepeaterPlacement ? 1 : 0,
          equipo_alias: String(o.equipoAlias || "").trim(),
          equipo_numero_serie: String(o.equipoSerial || "").trim(),
          scaleX: scE.scaleX,
          scaleY: scE.scaleY,
          placement_pivot: "top",
        };
        const paEq = planAnchorPayloadFromObject(o);
        if (paEq) {
          metaEq.plan_anchor = paEq;
        }
        appendCableadoDoneMetaTo(metaEq, o);
        out.push({
          item_type: "equipo",
          label: o.label || "",
          pos_x: poseE.pos_x,
          pos_y: poseE.pos_y,
          rotation: poseE.rotation,
          meta: metaEq,
        });
      } else if (o.customType === "planEquipoInstalacion") {
        const poseI = placementPersistPose(o);
        const scI = metaScaleXYForPersist(o);
        const metaIn = {
          equipo_id: Number(o.equipoId) || 0,
          equipo_name: String(o.equipoName || ""),
          equipo_icon_bootstrap: String(o._iconBootstrap || ""),
          equipo_icon_svg: metaIconSvgForPersist(o._iconSvg),
          equipo_is_instalacion: o.isCctvPlacement ? 0 : 1,
          equipo_is_cctv: o.isCctvPlacement ? 1 : 0,
          equipo_alias: String(o.equipoAlias || "").trim(),
          equipo_numero_serie: String(o.equipoSerial || "").trim(),
          scaleX: scI.scaleX,
          scaleY: scI.scaleY,
          placement_pivot: "top",
        };
        const paIn = planAnchorPayloadFromObject(o);
        if (paIn) {
          metaIn.plan_anchor = paIn;
        }
        if (o.isCctvPlacement) {
          appendCableadoDoneMetaTo(metaIn, o);
        }
        out.push({
          item_type: "equipo_instalacion",
          label: o.label || "",
          pos_x: poseI.pos_x,
          pos_y: poseI.pos_y,
          rotation: poseI.rotation,
          meta: metaIn,
        });
      } else if (o.customType === "planMaterialDucteria") {
        const poseM = placementPersistPose(o);
        const scM = metaScaleXYForPersist(o);
        const metaMd = {
          duct_type_id: Number(o.ductTypeId) || 0,
          duct_type_name: String(o.ductTypeName || ""),
          duct_type_color: /^#[0-9A-Fa-f]{6}$/i.test(String(o.ductTypeColor || ""))
            ? String(o.ductTypeColor).toLowerCase()
            : "#f97316",
          duct_type_icon_svg: metaIconSvgForPersist(o._iconSvg),
          scaleX: scM.scaleX,
          scaleY: scM.scaleY,
          placement_pivot: "top",
        };
        const paMd = planAnchorPayloadFromObject(o);
        if (paMd) {
          metaMd.plan_anchor = paMd;
        }
        out.push({
          item_type: "material_ducteria",
          label: o.label || "",
          pos_x: poseM.pos_x,
          pos_y: poseM.pos_y,
          rotation: poseM.rotation,
          meta: metaMd,
        });
      } else if (o.customType === "planMaterialDucteriaForma") {
        const poseDf = placementPersistPose(o);
        const metaDf = materialDucteriaFormaMetaFromObject(o);
        const paDf = planAnchorPayloadFromObject(o);
        if (paDf) {
          metaDf.plan_anchor = paDf;
        }
        if (typeof console !== "undefined") {
          console.log("[ducteria] serialize forma", {
            shape: metaDf.shape,
            pos: { x: poseDf.pos_x, y: poseDf.pos_y },
            meta: metaDf,
          });
        }
        out.push({
          item_type: "material_ducteria_forma",
          label: o.label || "",
          pos_x: poseDf.pos_x,
          pos_y: poseDf.pos_y,
          rotation: poseDf.rotation,
          meta: metaDf,
        });
      }
    });
    syncPlanAnchorsFromCanvasLayout();
    return out;
  }

  /** Inventario: equipos seleccionables para alias/serie; no mover ni girar en el plano. */
  function applyInventoryPlacementInteractionLocks() {
    if (!inventoryMode) {
      return;
    }
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      if (!o || (o.customType !== "planEquipo" && o.customType !== "planEquipoInstalacion")) {
        return;
      }
      try {
        o.set({
          lockMovementX: true,
          lockMovementY: true,
          lockRotation: true,
          lockScalingX: true,
          lockScalingY: true,
          lockSkewingX: true,
          lockSkewingY: true,
          hasControls: false,
          hasBorders: false,
          hasRotatingPoint: false,
        });
        if (typeof o.setControlsVisibility === "function") {
          o.setControlsVisibility({
            mt: false,
            mb: false,
            ml: false,
            mr: false,
            bl: false,
            br: false,
            tl: false,
            tr: false,
            mtr: false,
          });
        }
      } catch (eInv) {
        /* ignore */
      }
      if (o.setCoords) {
        o.setCoords(true);
      }
    });
  }

  /** Plano en solo lectura (visor o vista smartphone): bloquea mover o seleccionar piezas. */
  function applyPlanEditorReadOnlyInteractionLocks() {
    if (!isPlanReadOnlyMode()) {
      return;
    }
    canvas.getObjects().forEach(function (o) {
      if (!o) {
        return;
      }
      const ct = o.customType;
      if (
        ct === "planMarker" ||
        ct === "planBarra" ||
        ct === "planBarraForma" ||
        ct === "planEquipo" ||
        ct === "planEquipoInstalacion" ||
        ct === "planMaterialDucteria" ||
        ct === "planMaterialDucteriaForma" ||
        ct === "planMaterialDucteriaNodo"
      ) {
        try {
          o.set({
            selectable: false,
            evented: false,
            lockMovementX: true,
            lockMovementY: true,
            lockRotation: true,
            lockScalingX: true,
            lockScalingY: true,
            hasControls: false,
            hasBorders: false,
            hasRotatingPoint: false,
            hoverCursor: "default",
          });
          o._smartphoneLockPos = { left: Number(o.left) || 0, top: Number(o.top) || 0 };
        } catch (eRo) {
          /* ignore */
        }
        if (o.setCoords) {
          o.setCoords(true);
        }
      }
    });
    try {
      canvas.discardActiveObject();
    } catch (eDa) {
      /* ignore */
    }
    canvas.requestRenderAll();
  }

  function persistPlacements() {
    if (isPlanReadOnlyMode()) {
      return;
    }
    if (!getPlacementsApiUrl()) {
      return;
    }
    applyInspectorAngleToSelection();
    if (placementsHydrating) {
      return;
    }
    if (placementsSaveInFlight) {
      placementsSaveQueued = true;
      return;
    }
    const placementsPayload = serialize();
    if (!Array.isArray(placementsPayload)) {
      setStatus("Error interno al serializar el plano. Recarga la página.");
      return;
    }
    const onCanvas = collectPlanPlacementsFromCanvasInOrder().length;
    if (onCanvas > 0 && placementsPayload.length === 0) {
      setStatus("Error: no se serializaron las piezas del plano. Recarga la página.");
      return;
    }
    if (onCanvas > 0 && placementsPayload.length < onCanvas) {
      setStatus("Error: no se serializaron todas las piezas; deselecciona o desagrupa e inténtalo de nuevo.");
      return;
    }
    const url = getPlacementsApiUrl();
    if (!url || url.indexOf("plano/placements") === -1) {
      setStatus("Error: URL de colocaciones incorrecta. Recarga con Ctrl+F5 (caché).");
      return;
    }
    placementsSaveInFlight = true;
    setStatus("Guardando…");
    const jsonBody = {
      placements: placementsPayload.slice(),
      placement_count: placementsPayload.length,
      save_context: ductStudio ? "ducteria" : cableadoStudio ? "cableado" : "plano",
    };
    if (typeof console !== "undefined") {
      const formasCnt = placementsPayload.filter(function (p) {
        return p && p.item_type === "material_ducteria_forma";
      }).length;
      console.log("[plan] POST placements", {
        total: placementsPayload.length,
        formas_ducteria: formasCnt,
        tipos: placementsPayload.map(function (p) { return p.item_type; }),
      });
    }
    let bodyStr = "";
    try {
      bodyStr = JSON.stringify(jsonBody);
    } catch (eJson) {
      placementsSaveInFlight = false;
      setStatus("Error al preparar el JSON del plano. Recarga la página.");
      return;
    }
    const fetchHeaders = {
      "Content-Type": "application/json;charset=UTF-8",
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
    };
    if (cfg.csrfHeader && cfg.csrfHash) {
      fetchHeaders[cfg.csrfHeader] = cfg.csrfHash;
    }
    fetch(url, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: fetchHeaders,
      body: bodyStr,
    })
      .then(function (r) {
        return r.text().then(function (text) {
          let j = {};
          try {
            j = text ? JSON.parse(text) : {};
          } catch (e1) {
            j = { ok: false, error: "invalid_json", raw: String(text || "").slice(0, 120) };
          }
          return { ok: r.ok, j: j, status: r.status };
        });
      })
      .then(function (res) {
        if (res.ok && res.j && res.j.ok) {
          let doneMsg = "Guardado.";
          const sc = res.j.saved_count;
          if (sc != null && Number.isFinite(Number(sc)) && res.j.mode === "save") {
            doneMsg = "Guardado (" + String(sc) + " pieza" + (Number(sc) === 1 ? "" : "s") + ").";
          }
          if (Array.isArray(res.j.placements)) {
            const incoming = res.j.placements;
            const localCount = collectPlanPlacementsFromCanvasInOrder().length;
            if (localCount > 0 && incoming.length === 0) {
              doneMsg = "El servidor devolvió 0 piezas; el lienzo no se vació. Revisa el servidor o la consola.";
            } else {
              applySavedPlacementsFromServerResponse(incoming);
              syncLocalPlacementsGeometryFromServerRows(incoming);
              if (incoming.length !== localCount) {
                doneMsg = "Guardado; la respuesta tenía distinto número de piezas. Recarga la página si hace falta.";
              }
            }
          }
          if (res.j.progress_percent != null && Number.isFinite(Number(res.j.progress_percent))) {
            const pp = Math.max(0, Math.min(100, Math.floor(Number(res.j.progress_percent))));
            doneMsg += " Avance del proyecto: " + String(pp) + " %.";
          }
          setStatus(doneMsg);
        } else {
          if (typeof console !== "undefined" && console.warn) {
            console.warn("Obra plano: fallo al guardar colocaciones", res.status, res.j);
          }
          const err = res.j && res.j.error ? String(res.j.error) : "";
          const hint = res.j && res.j.hint ? String(res.j.hint) : "";
          const msgs = res.j && res.j.messages ? JSON.stringify(res.j.messages) : "";
          const st = res.status ? " HTTP " + res.status : "";
          const core = err
            ? "Error al guardar" + st + " (" + err + (msgs && msgs !== "{}" ? ": " + msgs : "") + ")."
            : "Error al guardar" + st + ".";
          setStatus(hint ? core + " " + hint : core);
        }
      })
      .catch(function () {
        setStatus("Error de red o respuesta no válida.");
      })
      .finally(function () {
        placementsSaveInFlight = false;
        if (placementsSaveQueued) {
          placementsSaveQueued = false;
          persistPlacements();
        }
      });
  }

  function schedulePlacementsSave() {
    if (isPlanReadOnlyMode()) {
      return;
    }
    if (!getPlacementsApiUrl()) {
      return;
    }
    if (placementsHydrating) {
      return;
    }
    if (placementsSaveTimer) {
      window.clearTimeout(placementsSaveTimer);
    }
    placementsSaveTimer = window.setTimeout(function () {
      placementsSaveTimer = null;
      persistPlacements();
    }, PLACEMENT_SAVE_DEBOUNCE_MS);
  }

  let flushPlacementsAfterHydrateTimer = null;

  /** Cancela el debounce y guarda ya (soltar mouse, salir de la página). */
  function flushPlacementsSave() {
    if (isPlanReadOnlyMode()) {
      return;
    }
    if (!getPlacementsApiUrl()) {
      return;
    }
    if (placementsHydrating) {
      setStatus("Espera: sincronizando colocaciones del plano…");
      if (!flushPlacementsAfterHydrateTimer) {
        flushPlacementsAfterHydrateTimer = window.setTimeout(function () {
          flushPlacementsAfterHydrateTimer = null;
          flushPlacementsSave();
        }, 450);
      }
      return;
    }
    if (flushPlacementsAfterHydrateTimer) {
      window.clearTimeout(flushPlacementsAfterHydrateTimer);
      flushPlacementsAfterHydrateTimer = null;
    }
    if (placementsSaveTimer) {
      window.clearTimeout(placementsSaveTimer);
      placementsSaveTimer = null;
    }
    if (placementsSaveInFlight) {
      placementsSaveQueued = true;
      setStatus("Guardando… (se encola al terminar el envío en curso)");
      return;
    }
    persistPlacements();
  }

  /** Tras soltar: una pieza o una selección múltiple solo de piezas del plano. */
  function isPlacementModifiedTarget(o) {
    if (isPlanPlacementObject(o)) {
      return true;
    }
    if (o && isFabricActiveSelection(o)) {
      const objs = o.getObjects();
      if (!objs.length) {
        return false;
      }
      for (let i = 0; i < objs.length; i++) {
        if (!isPlanPlacementObject(objs[i])) {
          return false;
        }
      }
      return true;
    }
    return false;
  }

  function clearPlanPlacements() {
    const act = canvas.getActiveObject();
    if (act && isFabricActiveSelection(act)) {
      canvas.discardActiveObject();
    }
    canvas.getObjects().slice().forEach(function (o) {
      if (
        o.customType === "planMarker" ||
        o.customType === "planBarra" ||
        o.customType === "planBarraForma" ||
        o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma" ||
        o.customType === "planMaterialDucteriaNodo"
      ) {
        canvas.remove(o);
      }
    });
  }

  /** Incorpora filas remotas sin vaciar el lienzo (evita borrar piezas añadidas mientras el GET inicial aún no respondía). */
  function mergeRemotePlacementsWithoutClearing(data) {
    placementsHydrating = true;
    try {
      const existingIds = new Set();
      collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
        if (o.placementId == null || o.placementId === "") return;
        const n = Number(o.placementId);
        if (Number.isFinite(n)) existingIds.add(n);
      });
      (data.placements || []).forEach(function (row) {
        const rid = row.id != null ? Number(row.id) : NaN;
        if (Number.isFinite(rid) && existingIds.has(rid)) {
          return;
        }
        try {
          const obj = placementFromRow(row);
          if (obj) {
            canvas.add(obj);
            if (Number.isFinite(rid)) {
              existingIds.add(rid);
            }
          }
        } catch (eRow) {
          if (typeof console !== "undefined" && console.warn) {
            console.warn("Colocación omitida (fusión)", eRow);
          }
        }
      });
      reflowAnchoredPlacements();
      syncPlanBarrasVisibilityFromFlag();
      syncPlanEquiposVisibilityFromFlag();
      syncPlanRepetidoresVisibilityFromFlag();
      syncPlanEquipoInstalacionVisibilityFromFlag();
      syncPlanMaterialDucteriaVisibilityFromFlag();
      try {
        regenerateDuctLineNodes();
      } catch (eRdn1) {
        /* ignore */
      }
      if (ductStudio || cableadoStudio) {
        finalizeDuctStudioAfterPlacementSync();
      }
      if (bgFloorImage) {
        try {
          canvas.sendToBack(bgFloorImage);
        } catch (err) {
          /* ignore */
        }
      }
      canvas.requestRenderAll();
      applyInventoryPlacementInteractionLocks();
      applyPlanEditorReadOnlyInteractionLocks();
    } finally {
      placementsHydrating = false;
    }
  }

  function applyInitialPlacementsPayload(data, fetchStartedAt) {
    if (!data || !data.ok) {
      return;
    }
    const remote = Array.isArray(data.placements) ? data.placements : [];
    const localCount = collectPlanPlacementsFromCanvasInOrder().length;
    // El servidor devolvió [] pero el lienzo ya tiene piezas (muy rápido antes del GET, caché o imagen de fondo aún cargando).
    if (localCount > 0 && remote.length === 0) {
      if (typeof console !== "undefined" && console.warn) {
        console.warn("Obra plano: colocaciones remotas vacías con piezas en el lienzo; no se borra el canvas.");
      }
      mergeRemotePlacementsWithoutClearing(data);
      return;
    }
    if (lastPlacementLocalMutationAt > fetchStartedAt) {
      mergeRemotePlacementsWithoutClearing(data);
    } else {
      loadPlacements(data);
    }
  }

  function loadPlacements(data) {
    placementsHydrating = true;
    try {
      clearPlanPlacements();
      clearDuctHistory();
      clearBarrasHistory();
      (data.placements || []).forEach(function (row) {
        try {
          const obj = placementFromRow(row);
          if (obj) {
            canvas.add(obj);
          }
        } catch (eRow) {
          if (typeof console !== "undefined" && console.warn) {
            console.warn("Colocación omitida (fila inválida)", eRow);
          }
        }
      });
      reflowAnchoredPlacements();
      syncPlanBarrasVisibilityFromFlag();
      syncPlanEquiposVisibilityFromFlag();
      syncPlanRepetidoresVisibilityFromFlag();
      syncPlanEquipoInstalacionVisibilityFromFlag();
      syncPlanMaterialDucteriaVisibilityFromFlag();
      try {
        regenerateDuctLineNodes();
      } catch (eRdn2) {
        /* ignore */
      }
      if (ductStudio || cableadoStudio) {
        finalizeDuctStudioAfterPlacementSync();
      }
      if (bgFloorImage) {
        try {
          canvas.sendToBack(bgFloorImage);
        } catch (err) {
          /* ignore */
        }
      }
      canvas.requestRenderAll();
      applyInventoryPlacementInteractionLocks();
      applyPlanEditorReadOnlyInteractionLocks();
    } finally {
      placementsHydrating = false;
    }
  }

  /**
   * Tras POST exitoso: no usar loadPlacements (borra todo y rehidrata; si falla una fila el lienzo queda vacío).
   * El servidor ya persistió el mismo payload; solo asignamos placementId según el orden devuelto (id ASC).
   */
  function applySavedPlacementsFromServerResponse(rows) {
    if (!Array.isArray(rows)) {
      return;
    }
    const objs = collectPlanPlacementsFromCanvasInOrder();
    const n = Math.min(rows.length, objs.length);
    for (let i = 0; i < n; i++) {
      const rid = rows[i] != null && rows[i].id != null ? Number(rows[i].id) : NaN;
      if (Number.isFinite(rid)) {
        objs[i].placementId = rid;
        if (isPlanEquipoLikeObject(objs[i])) {
          objs[i]._placementHydratedFromDb = true;
        }
      }
    }
    syncPlanAnchorsFromCanvasLayout();
    if (bgFloorImage) {
      try {
        canvas.sendToBack(bgFloorImage);
      } catch (eSb) {
        /* ignore */
      }
    }
    canvas.requestRenderAll();
    if (rows.length !== objs.length && typeof console !== "undefined" && console.warn) {
      console.warn("plan placements: cantidad servidor vs lienzo", rows.length, objs.length);
    }
  }

  /** Alinea left/top/escala del lienzo con lo que devolvió el servidor (misma verdad que la BD tras guardar). */
  function syncLocalPlacementsGeometryFromServerRows(rows) {
    if (!Array.isArray(rows) || !rows.length) {
      return;
    }
    const byId = new Map();
    rows.forEach(function (row) {
      if (!row || row.id == null) {
        return;
      }
      const id = Number(row.id);
      if (!Number.isFinite(id)) {
        return;
      }
      byId.set(id, row);
    });
    collectPlanPlacementsFromCanvasInOrder().forEach(function (o) {
      const pid = o.placementId != null && o.placementId !== "" ? Number(o.placementId) : NaN;
      if (!Number.isFinite(pid)) {
        return;
      }
      const row = byId.get(pid);
      if (!row) {
        return;
      }
      try {
        const g = placementXYScaleFromRow(row);
        const rotRaw = row.rotation != null ? row.rotation : row.Rotation;
        const rotN = Number(rotRaw);
        const patch = {
          left: g.x,
          top: g.y,
          scaleX: g.scaleX,
          scaleY: g.scaleY,
          angle: Number.isFinite(rotN) ? rotN : 0,
        };
        if (isPlanEquipoLikeObject(o)) {
          const m = rowMeta(row);
          const topPv = String(m.placement_pivot || "").toLowerCase() === "top";
          patch.originX = "center";
          patch.originY = topPv ? "top" : "center";
        }
        o.set(patch);
        if (o.setCoords) {
          o.setCoords(true);
        }
      } catch (eSyncG) {
        if (typeof console !== "undefined" && console.warn) {
          console.warn("sync placement geom skip", eSyncG);
        }
      }
    });
    syncPlanBarrasVisibilityFromFlag();
    syncPlanEquiposVisibilityFromFlag();
    syncPlanRepetidoresVisibilityFromFlag();
    syncPlanEquipoInstalacionVisibilityFromFlag();
    syncPlanMaterialDucteriaVisibilityFromFlag();
    if (bgFloorImage) {
      try {
        canvas.sendToBack(bgFloorImage);
      } catch (eBg2) {
        /* ignore */
      }
    }
    syncPlanAnchorsFromCanvasLayout();
    canvas.requestRenderAll();
    initInstaladorPlacementRequestUi();
  }

  function isInstaladorMovablePlacement(o) {
    if (!o || !canUseInstaladorPlacementRequest()) {
      return false;
    }
    const t = String(o.item_type || "").toLowerCase();
    if (t === "equipo_instalacion" && o.isCctvPlacement) {
      return false;
    }
    return t === "equipo" || t === "repetidor" || t === "equipo_instalacion";
  }

  function findCanvasObjectByPlacementId(pid) {
    let found = null;
    canvas.getObjects().forEach(function (o) {
      if (Number(o.placementId) === pid) {
        found = o;
      }
    });
    return found;
  }

  function snapshotInstaladorRequestOrigins() {
    canvas.getObjects().forEach(function (o) {
      if (!isInstaladorMovablePlacement(o)) {
        return;
      }
      const pid = Number(o.placementId);
      if (!Number.isFinite(pid) || pid < 1) {
        return;
      }
      const pose = placementPersistPose(o);
      instaladorRequestOrigins[pid] = { pos_x: pose.pos_x, pos_y: pose.pos_y };
    });
  }

  function instaladorRequestHasMoved(pid) {
    const orig = instaladorRequestOrigins[pid];
    const obj = findCanvasObjectByPlacementId(pid);
    if (!orig || !obj) {
      return false;
    }
    const pose = placementPersistPose(obj);
    return Math.abs(pose.pos_x - orig.pos_x) >= 0.01 || Math.abs(pose.pos_y - orig.pos_y) >= 0.01;
  }

  function updateInstaladorRequestButton() {
    const btn = document.getElementById("plan-instalador-request-btn");
    if (!btn) {
      return;
    }
    const pid = instaladorPendingPlacementId;
    btn.disabled = !(pid && instaladorRequestHasMoved(pid));
  }

  function syncInstaladorRequestInteractivity() {
    if (!canUseInstaladorPlacementRequest()) {
      return;
    }
    canvas.selection = true;
    const baseVisible = !ductStudio && !cableadoStudio && !barrasMode;
    canvas.getObjects().forEach(function (o) {
      if (!isInstaladorMovablePlacement(o)) {
        return;
      }
      let show = true;
      if (o.customType === "planEquipo") {
        show = o.isRepeaterPlacement ? planRepetidoresLayerVisible : planEquiposLayerVisible;
      } else if (o.customType === "planEquipoInstalacion") {
        show = planInstOrCctvLayerVisibleForObject(o);
      }
      const inter = baseVisible && !!show;
      o.set({
        visible: !!show,
        selectable: inter,
        evented: inter,
        lockMovementX: !inter,
        lockMovementY: !inter,
      });
    });
    canvas.requestRenderAll();
    updateInstaladorRequestButton();
  }

  function onInstaladorPlacementMoved(o) {
    const pid = Number(o.placementId);
    if (!Number.isFinite(pid) || pid < 1) {
      return;
    }
    instaladorPendingPlacementId = pid;
    updateInstaladorRequestButton();
  }

  function submitInstaladorPlacementRequest() {
    const pid = instaladorPendingPlacementId;
    if (!pid || !placementChangeRequestUrl || !instaladorRequestHasMoved(pid)) {
      return;
    }
    const obj = findCanvasObjectByPlacementId(pid);
    if (!obj) {
      return;
    }
    const pose = placementPersistPose(obj);
    const fd = new FormData();
    if (cfg.csrfName && cfg.csrfHash) {
      fd.append(cfg.csrfName, cfg.csrfHash);
    }
    fd.append("placement_id", String(pid));
    fd.append("new_pos_x", String(pose.pos_x));
    fd.append("new_pos_y", String(pose.pos_y));
    const noteEl = document.getElementById("plan-instalador-request-note");
    if (noteEl && noteEl.value) {
      fd.append("note", String(noteEl.value).trim());
    }
    const btn = document.getElementById("plan-instalador-request-btn");
    if (btn) {
      btn.disabled = true;
    }
    setStatus("Enviando solicitud…");
    fetch(placementChangeRequestUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      body: fd,
    })
      .then(function (r) {
        return r.json();
      })
      .then(function (data) {
        if (cfg && data && data.csrfHash) {
          cfg.csrfHash = data.csrfHash;
        }
        if (!data || !data.ok) {
          setStatus((data && data.error) || "No se pudo enviar la solicitud.");
          updateInstaladorRequestButton();
          return;
        }
        instaladorRequestOrigins[pid] = { pos_x: pose.pos_x, pos_y: pose.pos_y };
        instaladorPendingPlacementId = null;
        if (noteEl) {
          noteEl.value = "";
        }
        setStatus(data.message || "Solicitud enviada. Espera autorización del administrador.");
        document.dispatchEvent(new CustomEvent("obra:notifications-changed"));
        updateInstaladorRequestButton();
      })
      .catch(function () {
        setStatus("Error de red al enviar la solicitud.");
        updateInstaladorRequestButton();
      });
  }

  function initInstaladorPlacementRequestUi() {
    if (!canUseInstaladorPlacementRequest()) {
      return;
    }
    snapshotInstaladorRequestOrigins();
    syncInstaladorRequestInteractivity();
    const btn = document.getElementById("plan-instalador-request-btn");
    if (btn && !btn.dataset.boundInstalador) {
      btn.dataset.boundInstalador = "1";
      btn.addEventListener("click", submitInstaladorPlacementRequest);
    }
  }

  function runInitialPlacementsFetch() {
    const started = Date.now();
    const boot = Array.isArray(cfg.initialPlacements) ? cfg.initialPlacements : [];
    if (boot.length > 0) {
      applyInitialPlacementsPayload({ ok: true, placements: boot.slice() }, 0);
    }
    const listUrl = getPlacementsApiUrl();
    if (!listUrl) {
      placementsFromServerReady = true;
      fitStage();
      return;
    }
    fetch(listUrl, { credentials: "same-origin", cache: "no-store" })
      .then(function (r) {
        return r.json();
      })
      .then(function (data) {
        if (data && data.ok) {
          const remote = Array.isArray(data.placements) ? data.placements : [];
          if (remote.length === 0 && boot.length > 0) {
            if (typeof console !== "undefined" && console.warn) {
              console.warn(
                "Obra plano: GET devolvió 0 colocaciones pero el HTML ya incluye datos de la BD; se ignora el GET vacío (posible caché)."
              );
            }
          } else {
            applyInitialPlacementsPayload(data, started);
          }
        }
        placementsFromServerReady = true;
      })
      .catch(function () {
        setStatus("No se pudieron cargar las posiciones.");
        placementsFromServerReady = true;
      })
      .finally(function () {
        fitStage();
        initInstaladorPlacementRequestUi();
      });
  }

  function layerToggleUsesPaletteIcon(btn) {
    return !!(btn && btn.classList && btn.classList.contains("duct-layer-panel__toggle--palette"));
  }

  function updateBarrasVisibilityToggleUI() {
    const vis = planBarrasLayerVisible;
    ["plan-barras-toggle-visible", "cableado-barras-toggle-visible", "ducteria-barras-toggle-visible"].forEach(function (id) {
      const btn = document.getElementById(id);
      if (!btn) return;
      btn.setAttribute("aria-pressed", vis ? "true" : "false");
      btn.title = vis ? "Ocultar barras en el plano" : "Mostrar barras en el plano";
      const ic = btn.querySelector("i");
      if (ic && !layerToggleUsesPaletteIcon(btn)) {
        ic.className = vis ? "bi bi-eye" : "bi bi-eye-slash";
      }
    });
  }

  function toggleBarrasLayerFromUi(e) {
    if (e) {
      e.stopPropagation();
    }
    planBarrasLayerVisible = !planBarrasLayerVisible;
    syncPlanBarrasVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(planBarrasLayerVisible ? "Barras visibles en el plano." : "Barras ocultas (siguen al guardar).");
  }

  function syncPlanBarrasVisibilityFromFlag() {
    canvas.getObjects().forEach(function (o) {
      if (o.customType !== "planBarra" && o.customType !== "planBarraForma") {
        return;
      }
      const show = planBarrasLayerVisible;
      if (cableadoStudio) {
        o.set({
          visible: show,
          selectable: !!show,
          evented: !!show,
          lockMovementX: true,
          lockMovementY: true,
          lockRotation: true,
          lockScalingX: true,
          lockScalingY: true,
          lockSkewingX: true,
          lockSkewingY: true,
          hasControls: false,
          hasBorders: !!show,
        });
      } else if (ductStudio) {
        const allow = !!show;
        o.set({
          visible: show,
          selectable: allow,
          evented: allow,
        });
        if (allow) {
          applyBarraNodosOnlyLocks(o);
        }
      } else {
        const allowBarra = show && !barraEsSoloVistaEnPlano() && !isPlanReadOnlyMode();
        if (o.customType === "planBarra") {
          o.set({ visible: show, selectable: allowBarra, evented: allowBarra });
          if (allowBarra) {
            applyBarraNodosOnlyLocks(o);
          }
        } else {
          const selFv = barrasFormaSelectableFabric();
          const evFv = barrasFormaEventedFabric();
          o.set({
            visible: show,
            selectable: allowBarra && selFv,
            evented: allowBarra && evFv,
          });
          if (allowBarra && selFv) {
            applyBarraNodosOnlyLocks(o);
          }
        }
      }
    });
    const active = canvas.getActiveObject();
    if (
      active &&
      (active.customType === "planBarra" || active.customType === "planBarraForma")
    ) {
      const clearBarSel =
        !planBarrasLayerVisible || (inventoryMode && !barrasMode);
      if (clearBarSel) {
        canvas.discardActiveObject();
        hideInspector();
      }
    }
    updateBarrasVisibilityToggleUI();
  }

  function updateEquiposVisibilityToggleUI() {
    const vis = planEquiposLayerVisible;
    ["plan-equipos-toggle-visible", "duct-equipos-toggle-visible", "barras-equipos-toggle-visible", "ducteria-equipos-toggle-visible"].forEach(function (id) {
      const btn = document.getElementById(id);
      if (!btn) return;
      btn.setAttribute("aria-pressed", vis ? "true" : "false");
      btn.title = vis
        ? "Ocultar equipos POS (no repetidores) en el plano"
        : "Mostrar equipos POS (no repetidores) en el plano";
      const ic = btn.querySelector("i");
      if (ic && !layerToggleUsesPaletteIcon(btn)) {
        ic.className = vis ? "bi bi-eye" : "bi bi-eye-slash";
      }
    });
  }

  function syncPlanEquiposVisibilityFromFlag() {
    const baseInteractive =
      (barrasMode ? false : !ductStudio && !cableadoStudio && planEquiposLayerVisible) && !isPlanReadOnlyMode();
    canvas.getObjects().forEach(function (o) {
      if (o.customType === "planEquipo" && !o.isRepeaterPlacement) {
        let interactive = baseInteractive;
        if (canUseInstaladorPlacementRequest() && planEquiposLayerVisible && isInstaladorMovablePlacement(o)) {
          interactive = true;
        }
        o.set({
          visible: planEquiposLayerVisible,
          evented: interactive,
          selectable: interactive,
        });
      }
    });
    const active = canvas.getActiveObject();
    if (
      !planEquiposLayerVisible &&
      active &&
      active.customType === "planEquipo" &&
      !active.isRepeaterPlacement
    ) {
      canvas.discardActiveObject();
      hideInspector();
    }
    if (inventoryMode) {
      applyInventoryPlacementInteractionLocks();
    }
    updateEquiposVisibilityToggleUI();
  }

  function updateRepetidoresVisibilityToggleUI() {
    const vis = planRepetidoresLayerVisible;
    ["plan-repetidores-toggle-visible", "duct-repetidores-toggle-visible", "barras-repetidores-toggle-visible", "ducteria-repetidores-toggle-visible"].forEach(function (id) {
      const btn = document.getElementById(id);
      if (!btn) return;
      btn.setAttribute("aria-pressed", vis ? "true" : "false");
      btn.title = vis
        ? id === "plan-repetidores-toggle-visible"
          ? "Ocultar equipos WiFi en el plano"
          : "Ocultar repetidores en el plano"
        : id === "plan-repetidores-toggle-visible"
          ? "Mostrar equipos WiFi en el plano"
          : "Mostrar repetidores en el plano";
      const ic = btn.querySelector("i");
      if (ic && !layerToggleUsesPaletteIcon(btn)) {
        ic.className = vis ? "bi bi-eye" : "bi bi-eye-slash";
      }
    });
  }

  function syncPlanRepetidoresVisibilityFromFlag() {
    const baseInteractive =
      (barrasMode ? false : !ductStudio && !cableadoStudio && planRepetidoresLayerVisible) && !isPlanReadOnlyMode();
    canvas.getObjects().forEach(function (o) {
      if (o.customType === "planEquipo" && o.isRepeaterPlacement) {
        let interactive = baseInteractive;
        if (canUseInstaladorPlacementRequest() && planRepetidoresLayerVisible && isInstaladorMovablePlacement(o)) {
          interactive = true;
        }
        o.set({
          visible: planRepetidoresLayerVisible,
          evented: interactive,
          selectable: interactive,
        });
      }
    });
    const active = canvas.getActiveObject();
    if (
      !planRepetidoresLayerVisible &&
      active &&
      active.customType === "planEquipo" &&
      active.isRepeaterPlacement
    ) {
      canvas.discardActiveObject();
      hideInspector();
    }
    if (inventoryMode) {
      applyInventoryPlacementInteractionLocks();
    }
    updateRepetidoresVisibilityToggleUI();
  }

  function updateInstalacionPopoverEyeUI() {
    const bothOn = ductStudio
      ? planMaterialDucteriaLayerVisible
      : planEquipoInstalacionLayerVisible &&
          planEquipoCctvLayerVisible &&
          planMaterialDucteriaLayerVisible;
    const btn = document.getElementById("plan-instalacion-toggle-visible");
    if (!btn) return;
    btn.setAttribute("aria-pressed", bothOn ? "true" : "false");
    btn.title = ductStudio
      ? bothOn
        ? "Ocultar material de ductería en el plano"
        : "Mostrar material de ductería en el plano"
      : bothOn
        ? "Ocultar en el plano material de ductería, equipos de red y CCTV"
        : "Mostrar en el plano material de ductería, equipos de red y CCTV";
    const ic = btn.querySelector("i");
    if (ic) {
      ic.className = bothOn ? "bi bi-eye" : "bi bi-eye-slash";
    }
  }

  /** Bloquea movimiento/rotación/escala de un planEquipoInstalacion (CCTV/red) cuando
     trabajamos en ductería‑cableado. Permanece visible y seleccionable para borrarlo o
     consultarlo, pero no se puede arrastrar por error. */
  function applyInstalacionDuctLocks(o) {
    if (!o || o.customType !== "planEquipoInstalacion") return;
    if (!ductStudio) return;
    o.set({
      lockMovementX: true,
      lockMovementY: true,
      lockRotation: true,
      lockScalingX: true,
      lockScalingY: true,
      lockSkewingX: true,
      lockSkewingY: true,
      hasControls: false,
      hasBorders: false,
    });
    try {
      if (typeof o.setControlsVisibility === "function") {
        o.setControlsVisibility({
          mt: false,
          mb: false,
          ml: false,
          mr: false,
          bl: false,
          br: false,
          tl: false,
          tr: false,
          mtr: false,
        });
      }
    } catch (eCv) {
      /* ignore */
    }
  }

  function syncPlanEquipoInstalacionVisibilityFromFlag() {
    canvas.getObjects().forEach(function (o) {
      if (o.customType === "planEquipoInstalacion") {
        const showI = planInstOrCctvLayerVisibleForObject(o);
        if (barrasMode) {
          o.set({ visible: showI, selectable: false, evented: false });
        } else if (ductStudio) {
          /* En ductería‑cableado: visible y seleccionable, pero NO movible. */
          o.set({ visible: showI, selectable: !!showI, evented: !!showI });
          if (showI) applyInstalacionDuctLocks(o);
        } else {
          let canTouchInst = showI && !isPlanReadOnlyMode();
          if (canUseInstaladorPlacementRequest() && showI && isInstaladorMovablePlacement(o)) {
            canTouchInst = true;
          }
          o.set({ visible: showI, selectable: canTouchInst, evented: canTouchInst });
        }
      }
    });
    const active = canvas.getActiveObject();
    if (active && active.customType === "planEquipoInstalacion") {
      if (!planInstOrCctvLayerVisibleForObject(active)) {
        canvas.discardActiveObject();
        hideInspector();
      }
    }
    if (inventoryMode) {
      applyInventoryPlacementInteractionLocks();
    }
    updateInstalacionPopoverEyeUI();
    updateRedVisibilityToggleUI();
    updateDuctCctvVisibilityToggleUI();
  }

  function syncPlanMaterialDucteriaVisibilityFromFlag() {
    const vis = materialDucteriaEffectiveVisible();
    const intMat = vis && !isPlanReadOnlyMode();
    canvas.getObjects().forEach(function (o) {
      if (
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma"
      ) {
        o.set({ visible: vis, evented: intMat, selectable: intMat });
      } else if (o.customType === "planMaterialDucteriaNodo") {
        o.set({ visible: vis, evented: intMat, selectable: intMat });
      }
    });
    const active = canvas.getActiveObject();
    if (
      !vis &&
      active &&
      (active.customType === "planMaterialDucteria" ||
        active.customType === "planMaterialDucteriaForma")
    ) {
      canvas.discardActiveObject();
      hideInspector();
    }
    updateInstalacionPopoverEyeUI();
    updateDuctCctvVisibilityToggleUI();
    applyToolMode();
  }

  function updateRedVisibilityToggleUI() {
    const vis = planEquipoInstalacionLayerVisible;
    ["plan-red-toggle-visible"].forEach(function (id) {
      const btn = document.getElementById(id);
      if (!btn) return;
      btn.setAttribute("aria-pressed", vis ? "true" : "false");
      btn.title = vis ? "Ocultar equipos de red en el plano" : "Mostrar equipos de red en el plano";
      const ic = btn.querySelector("i");
      if (ic) {
        ic.className = vis ? "bi bi-eye" : "bi bi-eye-slash";
      }
    });
  }

  function updateDuctCctvVisibilityToggleUI() {
    const vis = planEquipoCctvLayerVisible;
    ["plan-cctv-toggle-visible", "duct-cctv-toggle-visible", "barras-cctv-toggle-visible", "ducteria-cctv-toggle-visible"].forEach(function (id) {
      const btn = document.getElementById(id);
      if (!btn) return;
      btn.setAttribute("aria-pressed", vis ? "true" : "false");
      btn.title = vis ? "Ocultar equipos CCTV en el plano" : "Mostrar equipos CCTV en el plano";
      const ic = btn.querySelector("i");
      if (ic && !layerToggleUsesPaletteIcon(btn)) {
        ic.className = vis ? "bi bi-eye" : "bi bi-eye-slash";
      }
    });
  }

  function formatAngleDegreesForInspector(o) {
    const a = planObjectRotationForReadout(o);
    if (!Number.isFinite(a)) {
      return "0";
    }
    return String(Math.round(a));
  }

  function updateInspectorAngleReadout() {
    if (!inspAngle || !inspRowAngle || inspRowAngle.hidden) {
      return;
    }
    const o = canvas.getActiveObject();
    if (!o || (!isPlanEquipoLikeObject(o) && o.customType !== "planBarraForma")) {
      return;
    }
    if (document.activeElement === inspAngle) {
      return;
    }
    inspAngle.value = formatAngleDegreesForInspector(o);
  }

  function applyInspectorAngleToSelection() {
    if (!inspAngle || !inspRowAngle || inspRowAngle.hidden) {
      return;
    }
    const o = canvas.getActiveObject();
    if (!o || (!isPlanEquipoLikeObject(o) && o.customType !== "planBarraForma")) {
      return;
    }
    if (o.customType === "planBarraForma" && isBarraInspectorNodosSolamente()) {
      return;
    }
    if (
      inventoryMode &&
      (o.customType === "planEquipo" || o.customType === "planEquipoInstalacion")
    ) {
      return;
    }
    const raw = String(inspAngle.value || "").trim().replace(",", ".");
    const v = parseFloat(raw);
    if (!Number.isFinite(v)) {
      inspAngle.value = formatAngleDegreesForInspector(o);
      return;
    }
    o.set({ angle: v });
    if (o.setCoords) {
      o.setCoords(true);
    }
    canvas.requestRenderAll();
    schedulePlacementsSave();
  }

  function updateInspectorRoundRectReadout(forObj) {
    if (!inspRowRoundRect || inspRowRoundRect.hidden) {
      return;
    }
    const o = forObj || canvas.getActiveObject();
    if (!o || o.customType !== "planBarraForma" || o.barraFormaKind !== "roundrect") {
      return;
    }
    const inputs = [inspRoundRtTL, inspRoundRtTR, inspRoundRtBR, inspRoundRtBL];
    if (inputs.some(function (el) { return document.activeElement === el; })) {
      return;
    }
    const sx = Math.abs(Number(o.scaleX) || 1);
    const fmt = function (local) {
      return String(Math.round(Math.max(0, Number(local) || 0) * sx * 10) / 10);
    };
    if (String(o.type || "").toLowerCase() === "rect") {
      const rxL = Math.abs(Number(o.rx) || 0);
      const v = fmt(rxL);
      if (inspRoundRtTL) inspRoundRtTL.value = v;
      if (inspRoundRtTR) inspRoundRtTR.value = v;
      if (inspRoundRtBR) inspRoundRtBR.value = v;
      if (inspRoundRtBL) inspRoundRtBL.value = v;
      return;
    }
    if (inspRoundRtTL) inspRoundRtTL.value = fmt(o.barraCornerRTL);
    if (inspRoundRtTR) inspRoundRtTR.value = fmt(o.barraCornerRTR);
    if (inspRoundRtBR) inspRoundRtBR.value = fmt(o.barraCornerRBR);
    if (inspRoundRtBL) inspRoundRtBL.value = fmt(o.barraCornerRBL);
  }

  function applyInspectorRoundRectToSelection() {
    if (!inspRowRoundRect || inspRowRoundRect.hidden) {
      return;
    }
    if (isBarraInspectorNodosSolamente()) {
      return;
    }
    let o = canvas.getActiveObject();
    if (!o || o.customType !== "planBarraForma" || o.barraFormaKind !== "roundrect") {
      return;
    }
    if (String(o.type || "").toLowerCase() === "rect") {
      o = migrateLegacyRoundRectRectToPath(o);
    }
    const sx = Math.abs(Number(o.scaleX) || 1);
    function read(inp) {
      const raw = String((inp && inp.value) || "").trim().replace(",", ".");
      const v = parseFloat(raw);
      return Math.max(0, Number.isFinite(v) ? v : 0) / sx;
    }
    o.barraCornerRTL = read(inspRoundRtTL);
    o.barraCornerRTR = read(inspRoundRtTR);
    o.barraCornerRBR = read(inspRoundRtBR);
    o.barraCornerRBL = read(inspRoundRtBL);
    replacePlanBarraRoundRectFromCornerProps(o);
    syncInspectorFromSelection();
  }

  function showMarkerInspector(g) {
    if (!inspectorEl || !inspLabel) return;
    inspectorEl.classList.remove("plan-inspector--hidden");
    if (inspRowRoundRect) {
      inspRowRoundRect.hidden = true;
    }
    if (inspRowBarra) {
      inspRowBarra.hidden = true;
    }
    if (inspRowInventory) {
      inspRowInventory.hidden = true;
    }
    setPlanInspectorLabelEditable(true);
    if (inspRowAngle) {
      inspRowAngle.hidden = true;
    }
    if (inspTitle) inspTitle.textContent = "Zona seleccionada";
    if (inspLabelCaption) inspLabelCaption.textContent = "Nombre";
    if (inspRowCounters) inspRowCounters.hidden = false;
    if (inspFoot) {
      inspFoot.innerHTML = footMarkerHtml;
      inspFoot.hidden = false;
    }
    inspLabel.value = g.label || "";
    inspC1.value = String(g.metaCount1 ?? 0);
    inspC2.value = String(g.metaCount2 ?? 0);
    setInspectorSaveButtonLabel(inspectorSaveButtonDefaultLabel());
  }

  function showBarraInspector(g) {
    if (!inspectorEl || !inspLabel) return;
    inspectorEl.classList.remove("plan-inspector--hidden");
    const nodosSolo = isBarraInspectorNodosSolamente();
    if (inspRowRoundRect) {
      inspRowRoundRect.hidden = true;
    }
    if (inspRowBarra) {
      inspRowBarra.hidden = false;
    }
    if (inspRowInventory) {
      inspRowInventory.hidden = true;
    }
    setPlanInspectorLabelEditable(!nodosSolo && !cableadoStudio);
    if (inspRowAngle) {
      inspRowAngle.hidden = true;
    }
    if (inspTitle) {
      if (cableadoStudio) {
        inspTitle.textContent = "Nodos previstos en esta barra";
      } else {
        inspTitle.textContent = nodosSolo ? "Nodos de la barra" : "Propiedad de la Barra";
      }
    }
    if (inspLabelCaption) {
      inspLabelCaption.textContent =
        nodosSolo || cableadoStudio ? "Nombre (solo lectura)" : "Nombre";
    }
    if (inspRowCounters) inspRowCounters.hidden = true;
    if (inspFoot) {
      inspFoot.hidden = true;
    }
    if (inspBarraNodos) {
      inspBarraNodos.value = String(Number(g.barraCantidadNodos) >= 0 ? Number(g.barraCantidadNodos) : 0);
    }
    inspLabel.value = g.label || "";
    setInspectorSaveButtonLabel("Guardar");
  }

  function showBarraFormaInspector(g) {
    if (!inspectorEl || !inspLabel) return;
    inspectorEl.classList.remove("plan-inspector--hidden");
    const hasCat = Number(g.barraId) > 0;
    const nodosSolo = isBarraInspectorNodosSolamente();
    const isRR = String(g.barraFormaKind || "").toLowerCase() === "roundrect";
    if (inspRowBarra) {
      inspRowBarra.hidden = !hasCat;
    }
    if (inspRowInventory) {
      inspRowInventory.hidden = true;
    }
    setPlanInspectorLabelEditable(!nodosSolo && !(cableadoStudio && hasCat));
    if (inspRowAngle) {
      inspRowAngle.hidden = nodosSolo || cableadoStudio || barrasMode;
    }
    if (inspAngle) {
      inspAngle.value = formatAngleDegreesForInspector(g);
    }
    if (inspTitle) {
      if (cableadoStudio && hasCat) {
        inspTitle.textContent = "Nodos previstos en esta barra";
      } else if (nodosSolo && hasCat) {
        inspTitle.textContent = "Nodos de la barra";
      } else {
        inspTitle.textContent = hasCat ? "Barra dibujada" : "Forma en el plano";
      }
    }
    if (inspLabelCaption) {
      if (cableadoStudio && hasCat) {
        inspLabelCaption.textContent = "Nombre (solo lectura)";
      } else if (nodosSolo && hasCat) {
        inspLabelCaption.textContent = "Nombre (solo lectura)";
      } else {
        inspLabelCaption.textContent = hasCat ? "Nombre visible" : "Nota (opcional)";
      }
    }
    if (inspRowCounters) inspRowCounters.hidden = true;
    if (inspFoot) {
      inspFoot.hidden = true;
    }
    if (hasCat && inspBarraNodos) {
      inspBarraNodos.value = String(Number(g.barraCantidadNodos) >= 0 ? Number(g.barraCantidadNodos) : 0);
    }
    inspLabel.value = g.label || "";
    if (inspRowRoundRect) {
      inspRowRoundRect.hidden = nodosSolo || !isRR || cableadoStudio;
    }
    if (isRR && !cableadoStudio) {
      updateInspectorRoundRectReadout(g);
    }
    setInspectorSaveButtonLabel("Guardar");
  }

  function showEquipoInspector(g) {
    if (!inspectorEl || !inspLabel) return;
    inspectorEl.classList.remove("plan-inspector--hidden");
    if (inspRowRoundRect) {
      inspRowRoundRect.hidden = true;
    }
    if (inspRowBarra) {
      inspRowBarra.hidden = true;
    }
    const isInst = g.customType === "planEquipoInstalacion";
    const isMat = g.customType === "planMaterialDucteria";
    const invEquipoFields = inventoryMode && !isMat;

    if (invEquipoFields) {
      if (inspRowAngle) {
        inspRowAngle.hidden = true;
      }
      if (inspFoot) {
        inspFoot.hidden = true;
      }
      if (inspRowInventory) {
        inspRowInventory.hidden = false;
      }
      if (inspAlias) {
        inspAlias.value = String(g.equipoAlias || "").trim();
      }
      if (inspSerial) {
        inspSerial.value = String(g.equipoSerial || "").trim();
      }
      setPlanInspectorLabelEditable(false);
    } else {
      if (inspRowAngle) {
        inspRowAngle.hidden = false;
      }
      if (inspAngle) {
        inspAngle.value = formatAngleDegreesForInspector(g);
      }
      if (inspFoot) {
        inspFoot.hidden = true;
      }
      if (inspRowInventory) {
        inspRowInventory.hidden = true;
      }
      setPlanInspectorLabelEditable(!!isMat);
    }

    if (inspTitle) {
      if (isMat) {
        inspTitle.textContent = "Material de ductería";
      } else if (isInst) {
        inspTitle.textContent = g.isCctvPlacement ? "Equipos CCTV" : "Equipos de red";
      } else if (g.isRepeaterPlacement) {
        inspTitle.textContent = "Equipos WiFi";
      } else {
        inspTitle.textContent = "Equipos POS";
      }
    }
    if (inspLabelCaption) {
      if (isMat) {
        inspLabelCaption.textContent = "Material";
      } else if (inventoryMode) {
        inspLabelCaption.textContent = "Equipo:";
      } else {
        inspLabelCaption.textContent = "EQUIPO";
      }
    }
    if (inspRowCounters) inspRowCounters.hidden = true;
    inspLabel.value = g.label || "";
    setInspectorSaveButtonLabel(inspectorSaveButtonDefaultLabel());
  }

  function hideInspector() {
    if (!inspectorEl) return;
    inspectorEl.classList.add("plan-inspector--hidden");
    if (inspRowRoundRect) {
      inspRowRoundRect.hidden = true;
    }
    setPlanInspectorLabelEditable(true);
    setInspectorSaveButtonLabel(inspectorSaveButtonDefaultLabel());
  }

  function syncInspectorFromSelection() {
    const o = canvas.getActiveObject();
    if (o) {
      clearTapPlacePending();
    }
    if (o && o.customType === "planMarker") showMarkerInspector(o);
    else if (o && o.customType === "planBarra") showBarraInspector(o);
    else if (o && o.customType === "planBarraForma") showBarraFormaInspector(o);
    else if (
      o &&
      (o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria")
    ) {
      showEquipoInspector(o);
    }
    else hideInspector();
  }

  function readInspectorIntoSelection() {
    const o = canvas.getActiveObject();
    if (!o) return;
    if (o.customType === "planMarker") {
      o.label = (inspLabel && inspLabel.value) || "Zona";
      o.metaCount1 = parseInt(String(inspC1 && inspC1.value), 10) || 0;
      o.metaCount2 = parseInt(String(inspC2 && inspC2.value), 10) || 0;
      refreshMarkerVisual(o);
    } else if (o.customType === "planBarra") {
      if (!isBarraInspectorNodosSolamente() && !cableadoStudio) {
        o.label = (inspLabel && inspLabel.value) || o.barraName || "Barra";
      }
      const nd = parseInt(String(inspBarraNodos && inspBarraNodos.value), 10);
      o.barraCantidadNodos = Number.isFinite(nd) && nd >= 0 ? nd : 0;
      refreshBarraVisual(o);
    } else if (o.customType === "planBarraForma") {
      if (!isBarraInspectorNodosSolamente() && !cableadoStudio) {
        o.label = (inspLabel && inspLabel.value) || "";
      }
      if (Number(o.barraId) > 0 && inspBarraNodos) {
        const nd = parseInt(String(inspBarraNodos.value), 10);
        o.barraCantidadNodos = Number.isFinite(nd) && nd >= 0 ? nd : 0;
      }
      canvas.requestRenderAll();
    } else if (
      o.customType === "planEquipo" ||
      o.customType === "planEquipoInstalacion" ||
      o.customType === "planMaterialDucteria"
    ) {
      const lockEquipoLabel =
        o.customType === "planEquipo" || o.customType === "planEquipoInstalacion";
      if (lockEquipoLabel && inspLabel) {
        inspLabel.value = String(o.label || "");
      }
      if (!lockEquipoLabel) {
        o.label = (inspLabel && inspLabel.value) || o.equipoName || "Equipo";
        if (o.customType === "planMaterialDucteria") {
          o.ductTypeName = o.label;
          o.equipoName = o.label;
        }
      }
      if (
        inventoryMode &&
        (o.customType === "planEquipo" || o.customType === "planEquipoInstalacion")
      ) {
        o.equipoAlias = String(inspAlias && inspAlias.value ? inspAlias.value : "").trim();
        o.equipoSerial = String(inspSerial && inspSerial.value ? inspSerial.value : "").trim();
      }
      refreshEquipoVisual(o);
    }
  }

  canvas.on("selection:created", syncInspectorFromSelection);
  canvas.on("selection:updated", syncInspectorFromSelection);
  canvas.on("selection:cleared", function () {
    hideInspector();
    flushPlacementsSave();
  });

  canvas.on("object:moving", function (e) {
    if (planSmartphoneActive) {
      const blocked = e && e.target;
      if (blocked && blocked._smartphoneLockPos) {
        blocked.set({
          left: blocked._smartphoneLockPos.left,
          top: blocked._smartphoneLockPos.top,
        });
        blocked.setCoords();
        canvas.requestRenderAll();
      }
      return;
    }
    const t = e && e.target;
    if (!t) return;
    if (isFabricActiveSelection(t)) {
      if (isPlacementModifiedTarget(t)) {
        schedulePlacementsSave();
      }
      return;
    }
    if (!isPlanPlacementObject(t)) return;
    schedulePlacementsSave();
  });

  canvas.on("object:scaling", function (e) {
    const t = e && e.target;
    if (!t) return;
    if (isFabricActiveSelection(t)) {
      if (isPlacementModifiedTarget(t)) {
        schedulePlacementsSave();
      }
      return;
    }
    if (!isPlanPlacementObject(t)) return;
    updateInspectorRoundRectReadout();
    schedulePlacementsSave();
  });

  canvas.on("object:moving", function (opt) {
    const t = opt && opt.target;
    if (!t || t.customType !== "planMaterialDucteriaNodo") return;
    const conns = t._connectedLines;
    if (!conns || conns.length === 0) return;
    const nx = Number(t.left) || 0;
    const ny = Number(t.top) || 0;
    for (let i = 0; i < conns.length; i++) {
      setDuctLineEndpointTo(conns[i].line, conns[i].which, nx, ny);
    }
    canvas.requestRenderAll();
  });

  canvas.on("object:rotating", function (e) {
    const t = e && e.target;
    if (!t) return;
    if (isFabricActiveSelection(t)) {
      if (isPlacementModifiedTarget(t)) {
        schedulePlacementsSave();
      }
      return;
    }
    if (!isPlanPlacementObject(t)) return;
    updateInspectorAngleReadout();
    schedulePlacementsSave();
  });

  canvas.on("object:rotating", function (opt) {
    const e = opt && opt.e;
    if (!e || !e.shiftKey) return;
    const t = opt && opt.target;
    if (!t) return;
    if (
      t.customType !== "planMaterialDucteriaForma" &&
      t.customType !== "planBarraForma"
    ) {
      return;
    }
    let centerBefore = null;
    try {
      if (typeof t.getCenterPoint === "function") {
        centerBefore = t.getCenterPoint();
      }
    } catch (eC) {
      centerBefore = null;
    }
    const snap = 45;
    const a = Number(t.angle) || 0;
    let snapped = Math.round(a / snap) * snap;
    snapped = ((snapped % 360) + 360) % 360;
    t.set({ angle: snapped });
    if (centerBefore && typeof t.setPositionByOrigin === "function") {
      try {
        t.setPositionByOrigin(centerBefore, "center", "center");
      } catch (eS) {
        /* ignore */
      }
    }
    if (typeof t.setCoords === "function") {
      try {
        t.setCoords(true);
      } catch (eSc) {
        /* ignore */
      }
    }
  });

  canvas.on("object:modified", function (e) {
    if (placementSilentFabricUpdates > 0) {
      return;
    }
    const tgt = e && e.target;
    if (canUseInstaladorPlacementRequest() && tgt && isInstaladorMovablePlacement(tgt)) {
      onInstaladorPlacementMoved(tgt);
      return;
    }
    if (isPlanReadOnlyMode()) {
      return;
    }
    if (
      tgt &&
      tgt.customType === "planMaterialDucteriaNodo" &&
      Array.isArray(tgt._connectedLines)
    ) {
      /* Al soltar el nodo: persistimos los cambios en cada línea conectada, registramos un
         historial agrupado de "modify" y regeneramos los nodos en la nueva posición. */
      const conns = tgt._connectedLines;
      const before = tgt._beforeSnapshots || [];
      if (ductStudio) {
        for (let i = 0; i < before.length; i++) {
          const b = before[i];
          if (b && b.line && b.before) {
            pushDuctHistory({
              type: "modify",
              payload: { obj: b.line, before: b.before },
            });
          }
        }
      }
      tgt._connectedLines = null;
      tgt._beforeSnapshots = null;
      tgt._dragStartCenter = null;
      bumpPlacementLocalMutation();
      try {
        regenerateDuctLineNodes();
      } catch (eRgnNode) {
        /* ignore */
      }
      schedulePlacementsSave();
      setStatus(
        conns.length > 1
          ? "Nodo movido: " + conns.length + " líneas estiradas."
          : "Nodo movido."
      );
      return;
    }
    if (!isPlacementModifiedTarget(tgt)) return;
    if (tgt && tgt.customType === "planBarraForma" && tgt.barraFormaKind === "lshape") {
      normalizeLShapeFootprintAfterTransform(tgt);
    }
    updateInspectorAngleReadout();
    updateInspectorRoundRectReadout();
    if (tgt && tgt.customType === "planMaterialDucteriaForma") {
      try {
        regenerateDuctLineNodes();
      } catch (eRdn3) {
        /* ignore */
      }
      /* Historial: registrar modificación si capturamos el snapshot al iniciar interacción. */
      if (ductStudio && tgt._undoSnapshotPending) {
        pushDuctHistory({
          type: "modify",
          payload: { obj: tgt, before: tgt._undoSnapshotPending },
        });
        tgt._undoSnapshotPending = null;
      }
    }
    if (
      barrasMode &&
      tgt &&
      tgt._undoBarrasSnapshotPending &&
      (tgt.customType === "planMarker" ||
        tgt.customType === "planBarra" ||
        tgt.customType === "planBarraForma")
    ) {
      pushBarrasHistory({
        type: "modify",
        payload: { obj: tgt, before: tgt._undoBarrasSnapshotPending },
      });
      tgt._undoBarrasSnapshotPending = null;
    }
    flushPlacementsSave();
  });

  window.addEventListener("pagehide", function () {
    flushPlacementsSave();
  });
  canvas.on("object:added", function (e) {
    if (placementsHydrating) {
      return;
    }
    const o = e.target;
    if (
      o &&
      (o.customType === "planMarker" ||
        o.customType === "planBarra" ||
        o.customType === "planBarraForma" ||
        o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma")
    ) {
      schedulePlacementsSave();
    }
  });
  canvas.on("object:removed", function (e) {
    if (placementsHydrating) {
      return;
    }
    const o = e.target;
    if (
      o &&
      (o.customType === "planMarker" ||
        o.customType === "planBarra" ||
        o.customType === "planBarraForma" ||
        o.customType === "planEquipo" ||
        o.customType === "planEquipoInstalacion" ||
        o.customType === "planMaterialDucteria" ||
        o.customType === "planMaterialDucteriaForma")
    ) {
      if (o.customType === "planMaterialDucteriaForma") {
        try {
          regenerateDuctLineNodes();
        } catch (eRdn4) {
          /* ignore */
        }
      }
      schedulePlacementsSave();
    }
  });

  inspLabel &&
    inspLabel.addEventListener("beforeinput", function (ev) {
      if (inspLabel.readOnly) {
        ev.preventDefault();
      }
    });

  [inspLabel, inspC1, inspC2, inspAlias, inspSerial, inspBarraNodos].forEach(function (el) {
    el &&
      el.addEventListener("input", function () {
        readInspectorIntoSelection();
        schedulePlacementsSave();
      });
  });

  if (inspAngle) {
    inspAngle.addEventListener("change", function () {
      applyInspectorAngleToSelection();
    });
    inspAngle.addEventListener("keydown", function (ev) {
      if (ev && ev.key === "Enter") {
        ev.preventDefault();
        applyInspectorAngleToSelection();
        inspAngle.blur();
      }
    });
  }

  [inspRoundRtTL, inspRoundRtTR, inspRoundRtBR, inspRoundRtBL].forEach(function (el) {
    el &&
      el.addEventListener("change", function () {
        applyInspectorRoundRectToSelection();
      });
    el &&
      el.addEventListener("keydown", function (ev) {
        if (ev && ev.key === "Enter") {
          ev.preventDefault();
          applyInspectorRoundRectToSelection();
          el.blur();
        }
      });
  });

  document.getElementById("plan-insp-save-server")?.addEventListener("click", function () {
    readInspectorIntoSelection();
    flushPlacementsSave();
  });

  canvas.on("mouse:wheel", function (opt) {
    const e = opt.e;
    if (!cfg.hasImage) return;
    let z = canvas.getZoom();
    const delta = e.deltaY;
    z *= 0.999 ** delta;
    if (z > 5) z = 5;
    if (z < 0.25) z = 0.25;
    canvas.zoomToPoint(new fabric.Point(e.offsetX, e.offsetY), z);
    e.preventDefault();
    e.stopPropagation();
  });

  /** Devuelve el nodo de ductería más cercano al punto, dentro de un radio en mundo. */
  function findDuctNodeNear(px, py, radius) {
    const r = Number.isFinite(radius) ? radius : DUCT_NODE_RADIUS + 6;
    let best = null;
    let bestD = r;
    canvas.getObjects().forEach(function (o) {
      if (!o || o.customType !== "planMaterialDucteriaNodo") return;
      if (!o.evented || !o.visible) return;
      const dx = Number(o.left) - px;
      const dy = Number(o.top) - py;
      const d = Math.hypot(dx, dy);
      if (d <= bestD) {
        bestD = d;
        best = o;
      }
    });
    return best;
  }

  /* Magnetismo del nodo: si el cursor cae cerca de un nodo (aunque caiga fuera del círculo
     visible), forzamos a Fabric a considerar el nodo como objetivo del clic. Esto se hace
     ENVOLVIENDO canvas.findTarget para que la decisión se tome antes de configurar el
     arrastre, evitando que se agarre la línea de abajo y se mueva sola. */
  if (typeof canvas.findTarget === "function") {
    const _ductOriginalFindTarget = canvas.findTarget.bind(canvas);
    canvas.findTarget = function (e, skipGroup) {
      const original = _ductOriginalFindTarget(e, skipGroup);
      if (!ductStudio) return original;
      if (original && original.customType === "planMaterialDucteriaNodo") {
        return original;
      }
      try {
        const ptr = canvas.getPointer(e);
        const nearNode = findDuctNodeNear(
          ptr.x,
          ptr.y,
          DUCT_NODE_RADIUS + 10
        );
        if (nearNode) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] findTarget: magnetismo a nodo", {
              originalCustomType: original && original.customType,
              nodeId: nearNode.nodeId || null,
              pointer: { x: ptr.x, y: ptr.y },
              nodeCenter: { x: nearNode.left, y: nearNode.top },
            });
          }
          return nearNode;
        }
      } catch (eFt) {
        /* ignore */
      }
      return original;
    };
  }

  canvas.on("mouse:down", function (opt) {
    if (
      rootEl &&
      rootEl.classList.contains("plan-view--palette-dragging") &&
      !draggingFromPalette &&
      !pendingPaletteDropPayload &&
      !paletteCanvasDrag
    ) {
      resetPaletteDragUi();
    }
    if (tapPlacePending && paletteTapPlaceEnabled()) {
      const evTap = opt.e;
      if (evTap && evTap.button != null && evTap.button !== 0) {
        /* ignore */
      } else if (barrasMode && barrasDrawKind && tool === "select") {
        /* dibujo de forma de barra tiene prioridad */
      } else if (!(paletteCanvasDrag && paletteCanvasDrag.armed)) {
        if (!guardPlacementsReadyForAdd()) {
          return;
        }
        const pendingTap = tapPlacePending;
        if (
          !cableadoStudio &&
          (!ductStudio ||
            pendingTap.kind === "equipoInstalacion" ||
            pendingTap.kind === "materialDucteria")
        ) {
          const ptrTap = canvas.getPointer(opt.e);
          clearTapPlacePending();
          placePalettePending(pendingTap, ptrTap.x, ptrTap.y);
          closeCatalogPopovers(true);
          setStatus("");
          canvas.requestRenderAll();
          return;
        }
        clearTapPlacePending();
      }
    }
    /* Para deshacer cambios de transformación (mover/girar/escalar) en formas de ductería,
       capturamos el estado actual al iniciar la interacción. Si `object:modified` llega después,
       se registra como entrada `modify` en el historial. */
    const _tgtDownDuct = opt && opt.target;
    if (
      ductStudio &&
      _tgtDownDuct &&
      _tgtDownDuct.customType === "planMaterialDucteriaForma" &&
      !_tgtDownDuct._undoSnapshotPending
    ) {
      _tgtDownDuct._undoSnapshotPending = snapshotDuctFormaObject(_tgtDownDuct);
    }
    /* Mismo patrón para objetos del módulo Barras. */
    if (
      barrasMode &&
      _tgtDownDuct &&
      (_tgtDownDuct.customType === "planMarker" ||
        _tgtDownDuct.customType === "planBarra" ||
        _tgtDownDuct.customType === "planBarraForma") &&
      !_tgtDownDuct._undoBarrasSnapshotPending
    ) {
      _tgtDownDuct._undoBarrasSnapshotPending = snapshotBarrasObject(_tgtDownDuct);
    }
    /* Al iniciar arrastre de un nodo identificamos las líneas que se moverán con él.
       Combinamos dos fuentes:
        1) `_clusterEndpoints` memorizado al crear el nodo (lo que ya estaba unido al regenerar).
        2) Búsqueda por tolerancia ampliada (DUCT_NODE_DRAG_PICKUP) para "imantar" extremos
           visualmente cercanos al centro del nodo que no estaban en el cluster original.
       La unión cubre el caso de líneas dibujadas con pequeñas derivas que el usuario asume
       conectadas pero quedaron justo fuera del cluster. */
    if (
      ductStudio &&
      _tgtDownDuct &&
      _tgtDownDuct.customType === "planMaterialDucteriaNodo"
    ) {
      const nx0 = Number(_tgtDownDuct.left) || 0;
      const ny0 = Number(_tgtDownDuct.top) || 0;
      const conns = [];
      const seenKey = new Set();
      function addConn(line, which) {
        if (!line || canvas.getObjects().indexOf(line) < 0) return;
        if (line.customType !== "planMaterialDucteriaForma") return;
        if (!line._uid) {
          line._uid = Math.random().toString(36).slice(2);
        }
        const key = line._uid + "|" + which;
        if (seenKey.has(key)) return;
        seenKey.add(key);
        conns.push({ line: line, which: which });
      }
      const debugDetails = [];
      /* Fuente PRIMARIA de verdad: el nodeId. Recogemos TODA línea/extremo con el mismo
         nodeId, sin importar distancias. Esto garantiza que la matriz nunca se
         desprenda al mover el nodo. */
      const nodeId = _tgtDownDuct.nodeId || null;
      if (nodeId) {
        findDuctLinesByNodeId(nodeId).forEach(function (c) {
          const before = conns.length;
          addConn(c.line, c.which);
          if (conns.length > before) debugDetails.push("nodeId:" + c.which);
        });
      }
      /* Fuentes complementarias (defensivas): cluster memorizado + imantación espacial.
         Estas existen para soportar líneas legacy o estados intermedios sin nodeId. */
      if (Array.isArray(_tgtDownDuct._clusterEndpoints)) {
        _tgtDownDuct._clusterEndpoints.forEach(function (c) {
          if (!c) return;
          const before = conns.length;
          addConn(c.line, c.which);
          if (conns.length > before) debugDetails.push("cluster:" + c.which);
        });
      }
      findDuctLinesAtPoint(nx0, ny0, DUCT_NODE_DRAG_PICKUP).forEach(function (c) {
        const before = conns.length;
        addConn(c.line, c.which);
        if (conns.length > before) debugDetails.push("imantado:" + c.which);
      });
      /* Antes de mover, "alineamos" todos los extremos al centro exacto del nodo. Esto
         garantiza que líneas con pequeñas derivas se peguen al nodo desde el primer pixel
         de arrastre y eviten verse separadas. También unificamos su nodeId al del nodo
         para que en regeneraciones futuras sigan compartiendo identidad. */
      conns.forEach(function (c) {
        setDuctLineEndpointTo(c.line, c.which, nx0, ny0);
        if (nodeId) setDuctLineNodeId(c.line, c.which, nodeId);
      });
      _tgtDownDuct._connectedLines = conns;
      _tgtDownDuct._dragStartCenter = { x: nx0, y: ny0 };
      _tgtDownDuct._beforeSnapshots = conns.map(function (c) {
        return { line: c.line, before: snapshotDuctFormaObject(c.line) };
      });
      if (typeof console !== "undefined") {
        console.log("[ducteria] nodo: inicio de arrastre", {
          centro: { x: nx0, y: ny0 },
          nodeId: nodeId,
          conectadas: conns.length,
          detalle: debugDetails,
        });
      }
    }
    if (cableadoStudio && opt.target && !planEditorReadOnly && !planCableadoVisorReadOnly) {
      const br = resolveCableadoBarraFromTarget(opt.target);
      if (br) {
        const ev = opt.e;
        if (ev && ev.button != null && ev.button !== 0) {
          return;
        }
        if (ev && ev.detail === 2) {
          handleCableadoBarraToggleClick(br);
          try {
            canvas.setActiveObject(br);
          } catch (eSetBr) {
            /* ignore */
          }
          syncInspectorFromSelection();
          canvas.requestRenderAll();
          return;
        }
        try {
          canvas.setActiveObject(br);
        } catch (eSetBr2) {
          /* ignore */
        }
        canvas.requestRenderAll();
        return;
      }
      const g = resolveCableadoClickGroupFromTarget(opt.target);
      if (g) {
        const ev = opt.e;
        if (ev && ev.button != null && ev.button !== 0) {
          return;
        }
        g.cableadoDone = !g.cableadoDone;
        setCableadoDoneAttributionOnGroup(g, g.cableadoDone);
        applyCableadoDoneVisualToGroup(g);
        bumpPlacementLocalMutation();
        schedulePlacementsSave();
        if (g.cableadoDone) {
          const who = String(g.cableadoDoneByName || g.cableadoDoneByUsername || "").trim();
          setStatus(who ? "Cableado listo (ícono negro). Marcado por: " + who + "." : "Cableado listo: ícono en negro.");
        } else {
          setStatus("Pendiente de cableado (ícono a color).");
        }
        try {
          canvas.discardActiveObject();
        } catch (eDisc) {
          /* ignore */
        }
        hideInspector();
        canvas.requestRenderAll();
        return;
      }
    }
    if (
      barrasMode &&
      barrasDrawKind &&
      tool === "select" &&
      !ductStudio &&
      !cableadoStudio
    ) {
      const ev = opt.e;
      if (ev && ev.button != null && ev.button !== 0) {
        return;
      }
      if (!guardPlacementsReadyForAdd()) {
        return;
      }
      const tgt = opt.target;
      if (tgt && tgt.customType !== "barraFormaPreview" && isPlanPlacementObject(tgt)) {
        return;
      }
      const ptr = canvas.getPointer(opt.e);
      if (
        barrasDrawKind === "square" ||
        barrasDrawKind === "semicircle" ||
        barrasDrawKind === "roundrect" ||
        barrasDrawKind === "circle" ||
        barrasDrawKind === "lshape"
      ) {
        barrasShapeDrag = { kind: barrasDrawKind, x0: ptr.x, y0: ptr.y };
        canvas.selection = false;
        try {
          ev.preventDefault();
          ev.stopPropagation();
        } catch (eDr) {
          /* ignore */
        }
        return;
      }
    }
    if (
      ductStudio &&
      ductFormaDrawKind &&
      tool === "select"
    ) {
      const ev = opt.e;
      if (ev && ev.button != null && ev.button !== 0) {
        return;
      }
      if (!guardPlacementsReadyForAdd()) {
        if (typeof console !== "undefined") {
          console.log("[ducteria] mouse:down bloqueado: placements aún no listos");
        }
        return;
      }
      const ptr = canvas.getPointer(opt.e);
      const tgt = opt.target;
      if (ductFormaDrawKind === "line") {
        /* Pluma estilo Illustrator: la acción se ejecuta en mouse:up. */
        const nearEndpoint = !!findNearestDuctLineEndpoint(ptr.x, ptr.y, DUCT_PEN_SNAP_RADIUS);
        const clickedOnExistingForma =
          tgt &&
          tgt.customType === "planMaterialDucteriaForma";
        const clickedOnNode =
          tgt && tgt.customType === "planMaterialDucteriaNodo";
        /* Si no hay un trazo activo y el usuario clica un nodo, dejamos que Fabric lo
           maneje (arrastre del nodo) en lugar de iniciar un nuevo ancla de pluma. */
        if (clickedOnNode && !ductFormaPenState) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] pluma: clic sobre nodo → permitir arrastre");
          }
          return;
        }
        /* Si no hay un trazo activo y el usuario clica en el cuerpo de una línea/forma existente
           (no cerca de un extremo), dejamos que Fabric la seleccione: así puede borrarla con
           Backspace sin tener que salir de la herramienta Pluma. */
        if (clickedOnExistingForma && !nearEndpoint && !ductFormaPenState) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] pluma: clic sobre forma existente → selección normal para permitir editar/borrar");
          }
          return;
        }
        if (
          tgt &&
          tgt.customType !== "ductFormaPreview" &&
          tgt.customType !== "planMaterialDucteriaNodo" &&
          isPlanPlacementObject(tgt) &&
          !clickedOnExistingForma
        ) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] pluma: click sobre otro placement, se ignora para no seleccionarlo");
          }
        }
        canvas.selection = false;
        try {
          canvas.discardActiveObject();
        } catch (eDA0) {
          /* ignore */
        }
        try {
          ev.preventDefault();
          ev.stopPropagation();
        } catch (eDr0) {
          /* ignore */
        }
        return;
      }
      if (ductFormaDrawKind === "roundrect") {
        if (tgt && tgt.customType !== "ductFormaPreview" && isPlanPlacementObject(tgt)) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] mouse:down ignorado: click sobre placement existente", tgt.customType);
          }
          return;
        }
        ductFormaShapeDrag = {
          kind: ductFormaDrawKind,
          x0: ptr.x,
          y0: ptr.y,
        };
        canvas.selection = false;
        if (typeof console !== "undefined") {
          console.log("[ducteria] mouse:down inicia drag (roundrect)", { x: ptr.x, y: ptr.y });
        }
        try {
          ev.preventDefault();
          ev.stopPropagation();
        } catch (eDr2) {
          /* ignore */
        }
        return;
      }
    }
    if (tool !== "pan") return;
    if (opt.target) return;
    isPanning = true;
    lastPan = { x: opt.e.clientX, y: opt.e.clientY };
    canvas.defaultCursor = "grabbing";
  });

  canvas.on("mouse:move", function (opt) {
    if (barrasShapeDrag && barrasMode) {
      updateBarrasShapeDrag(opt);
      return;
    }
    if (ductFormaShapeDrag && ductStudio) {
      updateDuctFormaShapeDrag(opt);
      return;
    }
    if (ductStudio && ductFormaDrawKind === "line" && ductFormaPenState) {
      updateDuctFormaPenPreview(opt);
      return;
    }
    if (!isPanning) return;
    const dx = opt.e.clientX - lastPan.x;
    const dy = opt.e.clientY - lastPan.y;
    lastPan = { x: opt.e.clientX, y: opt.e.clientY };
    canvas.relativePan(new fabric.Point(dx, dy));
  });

  canvas.on("mouse:up", function (opt) {
    if (barrasShapeDrag && barrasMode) {
      finishBarrasShapeDrag(opt);
      applyToolMode();
      return;
    }
    if (ductFormaShapeDrag && ductStudio) {
      finishDuctFormaShapeDrag(opt);
      applyToolMode();
      return;
    }
    if (ductStudio && ductFormaDrawKind === "line" && tool === "select") {
      const ev = opt.e;
      if (!ev || ev.button == null || ev.button === 0) {
        /* Doble clic: cierra el trazo activo en lugar de agregar otro ancla. */
        if (ductFormaPenState && ev && ev.detail >= 2) {
          cancelDuctFormaPenPath("Pluma: trazo cerrado.");
          applyToolMode();
          return;
        }
        /* Si el clic cayó sobre una forma existente y NO hay trazo activo, fue selección
           (no acción de pluma). No agregamos ancla, dejamos que Fabric maneje la selección. */
        const tgtUp = opt.target;
        if (
          !ductFormaPenState &&
          tgtUp &&
          tgtUp.customType === "planMaterialDucteriaNodo"
        ) {
          if (typeof console !== "undefined") {
            console.log("[ducteria] pluma: mouse:up sobre nodo → no se crea ancla");
          }
          return;
        }
        if (
          !ductFormaPenState &&
          tgtUp &&
          tgtUp.customType === "planMaterialDucteriaForma"
        ) {
          const ptrUp = canvas.getPointer(opt.e);
          const nearEndUp = !!findNearestDuctLineEndpoint(ptrUp.x, ptrUp.y, DUCT_PEN_SNAP_RADIUS);
          if (!nearEndUp) {
            if (typeof console !== "undefined") {
              console.log("[ducteria] pluma: mouse:up sobre forma existente → no se crea ancla");
            }
            return;
          }
        }
        if (handleDuctFormaPenClick(opt)) {
          applyToolMode();
          return;
        }
      }
    }
    if (isPanning) {
      isPanning = false;
      const shapeCrossUp =
        (barrasMode && barrasDrawKind && tool === "select") ||
        (ductStudio && ductFormaDrawKind && tool === "select");
      canvas.defaultCursor = tool === "pan" ? "grab" : shapeCrossUp ? "crosshair" : "default";
    }
  });

  document.querySelectorAll("[data-plan-tool]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      clearTapPlacePending();
      const t = btn.getAttribute("data-plan-tool");
      if (!t || btn.disabled) return;
      tool = t;
      barrasDrawKind = null;
      clearBarrasShapeDraft();
      ductFormaDrawKind = null;
      clearDuctFormaShapeDraft();
      applyToolMode();
    });
  });

  document.querySelectorAll("[data-barras-shape]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (!barrasMode || btn.disabled) return;
      const k = btn.getAttribute("data-barras-shape");
      if (!k) return;
      clearTapPlacePending();
      resetPaletteDragUi();
      tool = "select";
      barrasDrawKind = k;
      clearBarrasShapeDraft();
      document.querySelectorAll("[data-plan-tool]").forEach(function (b2) {
        b2.classList.toggle("plan-tool--active", b2.getAttribute("data-plan-tool") === "select");
      });
      applyToolMode();
      setStatus("Arrastra en el plano para dibujar la forma de barra.");
    });
  });

  document.querySelectorAll("[data-ducteria-shape]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (typeof console !== "undefined") {
        console.log("[ducteria] click herramienta", {
          kind: btn.getAttribute("data-ducteria-shape"),
          ductStudio,
          disabled: btn.disabled,
        });
      }
      if (!ductStudio || btn.disabled) return;
      const k = btn.getAttribute("data-ducteria-shape");
      if (!k) return;
      clearTapPlacePending();
      tool = "select";
      ductFormaDrawKind = k;
      clearDuctFormaShapeDraft();
      document.querySelectorAll("[data-plan-tool]").forEach(function (b2) {
        b2.classList.toggle("plan-tool--active", b2.getAttribute("data-plan-tool") === "select");
      });
      applyToolMode();
      const msg = k === "line"
        ? "Pluma: haz clic para fijar puntos. Shift = horizontal/vertical/45°. Esc o doble clic cierran el trazo."
        : "Arrastra en el plano para dibujar el rectángulo con esquinas redondeadas.";
      setStatus(msg);
    });
  });

  const ROT_STEP = 15;

  function rotateSelectedPlacement(deltaDeg) {
    const o = canvas.getActiveObject();
    if (isPlanReadOnlyMode()) {
      setStatus("Solo lectura: no puedes girar piezas en el plano.");
      return;
    }
    if (cableadoStudio) {
      setStatus(
        "En cableado no se usa el giro del plano. Toca equipos o barras para marcar avance y usa Guardar."
      );
      return;
    }
    if (o && (o.customType === "planBarra" || o.customType === "planBarraForma") && !barrasMode) {
      setStatus("Mover o girar barras solo en el módulo Barras.");
      return;
    }
    if (ductStudio) {
      if (!o || !isPlanDuctStudioEditableObject(o)) {
        setStatus("En ductería solo puedes girar material de ductería, equipos de red o CCTV.");
        return;
      }
    } else {
      const rotOk =
        o &&
        (o.customType === "planMarker" ||
          o.customType === "planBarra" ||
          o.customType === "planBarraForma" ||
          o.customType === "planEquipo" ||
          o.customType === "planEquipoInstalacion");
      if (!rotOk) {
        setStatus("Selecciona una zona, barra, equipo o red/CCTV en el plano para girarlo.");
        return;
      }
    }
    o.set({ angle: (o.angle || 0) + deltaDeg });
    o.setCoords();
    canvas.requestRenderAll();
    setStatus("Giro: " + Math.round(o.angle) + "°");
    updateInspectorAngleReadout();
    schedulePlacementsSave();
  }

  document.getElementById("btn-plan-rotate-ccw")?.addEventListener("click", function () {
    rotateSelectedPlacement(-ROT_STEP);
  });
  document.getElementById("btn-plan-rotate-cw")?.addEventListener("click", function () {
    rotateSelectedPlacement(ROT_STEP);
  });
  document.getElementById("btn-plan-ducteria-undo")?.addEventListener("click", function (ev) {
    if (ev) ev.preventDefault();
    undoDuctHistory();
  });
  updateDuctUndoButtonUI();
  document.getElementById("btn-plan-barras-undo")?.addEventListener("click", function (ev) {
    if (ev) ev.preventDefault();
    undoBarrasHistory();
  });
  updateBarrasUndoButtonUI();

  function isTypingInFormField() {
    const el = document.activeElement;
    if (!el || !el.tagName) return false;
    const tag = el.tagName.toLowerCase();
    if (tag === "input" || tag === "textarea" || tag === "select") return true;
    if (el.isContentEditable) return true;
    return false;
  }

  document.addEventListener("keydown", function (e) {
    if (isPlanReadOnlyMode()) {
      if (isTypingInFormField()) {
        return;
      }
      const ch0 = e.key && e.key.length === 1 ? e.key.toLowerCase() : "";
      const onlyViewShortcuts =
        (ch0 === "h" || ch0 === "s") && !e.ctrlKey && !e.metaKey && !e.altKey;
      if (!onlyViewShortcuts) {
        if (e.key === "Backspace" || e.key === "Delete") {
          e.preventDefault();
        }
        return;
      }
    }
    const ch = e.key && e.key.length === 1 ? e.key.toLowerCase() : "";
    if (
      (ch === "h" || ch === "s") &&
      !isTypingInFormField() &&
      !e.ctrlKey &&
      !e.metaKey &&
      !e.altKey
    ) {
      e.preventDefault();
      clearTapPlacePending();
      if (ch === "h") {
        tool = "pan";
        barrasDrawKind = null;
        clearBarrasShapeDraft();
        ductFormaDrawKind = null;
        clearDuctFormaShapeDraft();
        applyToolMode();
        setStatus("Mover vista: arrastra el fondo del plano (tecla H).");
        return;
      }
      tool = "select";
      barrasDrawKind = null;
      clearBarrasShapeDraft();
      ductFormaDrawKind = null;
      clearDuctFormaShapeDraft();
      applyToolMode();
      setStatus("Seleccionar (tecla S).");
      return;
    }
    if (barrasMode && !ductStudio && !cableadoStudio) {
      if (e.key === "Escape" && !isTypingInFormField()) {
        barrasDrawKind = null;
        clearBarrasShapeDraft();
        updateBarrasShapeToolbarUI();
        applyToolMode();
        setStatus("Herramienta de dibujo cancelada.");
        return;
      }
      /* Ctrl/Cmd+Z deshace en el módulo Barras. */
      if (
        (e.key === "z" || e.key === "Z") &&
        (e.ctrlKey || e.metaKey) &&
        !e.shiftKey &&
        !isTypingInFormField()
      ) {
        e.preventDefault();
        undoBarrasHistory();
        return;
      }
    }
    if (ductStudio) {
      if (e.key === "Escape" && !isTypingInFormField()) {
        if (ductFormaPenState) {
          /* Si hay un trazo de pluma activo, ESC sólo cierra el trazo (permanece la herramienta). */
          cancelDuctFormaPenPath("Pluma: trazo cerrado.");
          return;
        }
        ductFormaDrawKind = null;
        clearDuctFormaShapeDraft();
        updateDuctFormaShapeToolbarUI();
        applyToolMode();
        setStatus("Herramienta de dibujo cancelada.");
        return;
      }
      if (e.key === "Enter" && ductFormaPenState && !isTypingInFormField()) {
        cancelDuctFormaPenPath("Pluma: trazo cerrado.");
        e.preventDefault();
        return;
      }
      /* Pluma activa: Backspace/Delete deshace el último segmento (o el ancla inicial). */
      if (
        (e.key === "Backspace" || e.key === "Delete") &&
        ductFormaPenState &&
        ductFormaDrawKind === "line" &&
        !isTypingInFormField()
      ) {
        e.preventDefault();
        if (ductFormaPenState.lastSegment) {
          const lastSeg = ductFormaPenState.lastSegment;
          /* Historial: registrar el borrado del segmento para que se pueda recuperar con
             el botón Deshacer (el undo del trazo es además registrado como entrada normal). */
          pushDuctHistory({
            type: "delete",
            payload: { snapshot: snapshotDuctFormaObject(lastSeg) },
          });
          try {
            canvas.remove(lastSeg);
          } catch (eRmSeg) {
            /* ignore */
          }
          const prev = ductFormaPenState.previousPoint;
          ductFormaPenState.lastSegment = null;
          if (prev) {
            ductFormaPenState.lastPoint = { x: prev.x, y: prev.y };
            ductFormaPenState.previousPoint = null;
          }
          bumpPlacementLocalMutation();
          try {
            regenerateDuctLineNodes();
          } catch (eRgU) {
            /* ignore */
          }
          schedulePlacementsSave();
          removeDuctFormaShapePreview();
          canvas.requestRenderAll();
          setStatus("Pluma: último segmento deshecho.");
        } else {
          cancelDuctFormaPenPath("Pluma: ancla inicial descartada.");
        }
        return;
      }
      /* Ctrl/Cmd+Z deshace usando el historial global del módulo. */
      if (
        (e.key === "z" || e.key === "Z") &&
        (e.ctrlKey || e.metaKey) &&
        !e.shiftKey &&
        !isTypingInFormField()
      ) {
        e.preventDefault();
        undoDuctHistory();
        return;
      }
    }
    if (e.key !== "Backspace" && e.key !== "Delete") return;
    if (isTypingInFormField()) return;
    const o = canvas.getActiveObject();
    /* Caso especial: nodo seleccionado en ductería. Borramos el nodo Y todas las líneas
       conectadas, para casos de "matriz huérfana" que el usuario no puede limpiar de
       otro modo. */
    if (o && o.customType === "planMaterialDucteriaNodo" && ductStudio) {
      e.preventDefault();
      const nodeId = o.nodeId || null;
      const conns = nodeId ? findDuctLinesByNodeId(nodeId) : [];
      const seenLines = new Set();
      conns.forEach(function (c) {
        if (!c || !c.line) return;
        if (seenLines.has(c.line)) return;
        seenLines.add(c.line);
        try {
          pushDuctHistory({
            type: "delete",
            payload: { snapshot: snapshotDuctFormaObject(c.line) },
          });
        } catch (eHist) {
          /* ignore */
        }
        try {
          canvas.remove(c.line);
        } catch (eRmL) {
          /* ignore */
        }
      });
      try {
        canvas.remove(o);
      } catch (eRmN) {
        /* ignore */
      }
      bumpPlacementLocalMutation();
      canvas.discardActiveObject();
      hideInspector();
      try {
        regenerateDuctLineNodes();
      } catch (eRgnDel) {
        /* ignore */
      }
      canvas.requestRenderAll();
      setStatus(
        seenLines.size > 0
          ? "Nodo y " + seenLines.size + " línea(s) eliminados."
          : "Nodo eliminado."
      );
      schedulePlacementsSave();
      return;
    }
    const delOk =
      o &&
      (barrasMode
        ? o.customType === "planMarker" || o.customType === "planBarra" || o.customType === "planBarraForma"
        : ((o.customType === "planMaterialDucteria" || o.customType === "planMaterialDucteriaForma") && ductStudio) ||
            o.customType === "planMarker" ||
            o.customType === "planBarra" ||
            o.customType === "planEquipo" ||
            o.customType === "planEquipoInstalacion");
    if (!delOk) {
      return;
    }
    if (cableadoStudio) {
      return;
    }
    if (ductStudio && !isPlanDuctStudioEditableObject(o)) {
      return;
    }
    e.preventDefault();
    if (o.customType === "planMaterialDucteriaForma" && ductStudio) {
      pushDuctHistory({
        type: "delete",
        payload: { snapshot: snapshotDuctFormaObject(o) },
      });
    }
    if (
      barrasMode &&
      (o.customType === "planMarker" ||
        o.customType === "planBarra" ||
        o.customType === "planBarraForma")
    ) {
      pushBarrasHistory({
        type: "delete",
        payload: { snapshot: snapshotBarrasObject(o) },
      });
    }
    canvas.remove(o);
    bumpPlacementLocalMutation();
    canvas.discardActiveObject();
    hideInspector();
    canvas.requestRenderAll();
    setStatus("Eliminado del plano.");
    schedulePlacementsSave();
  });

  document.getElementById("btn-zoom-in")?.addEventListener("click", function () {
    let z = canvas.getZoom() * 1.2;
    if (z > 5) z = 5;
    canvas.setZoom(z);
    canvas.requestRenderAll();
  });

  document.getElementById("btn-zoom-out")?.addEventListener("click", function () {
    let z = canvas.getZoom() / 1.2;
    if (z < 0.25) z = 0.25;
    canvas.setZoom(z);
    canvas.requestRenderAll();
  });

  document.getElementById("btn-fullscreen")?.addEventListener("click", function () {
    if (!rootEl) return;
    if (!document.fullscreenElement) {
      rootEl.classList.add("plan-view--fullscreen");
      rootEl.requestFullscreen().catch(function () {});
    } else {
      document.exitFullscreen();
    }
  });

  document.getElementById("plan-btn-save-placements")?.addEventListener("click", function () {
    flushPlacementsSave();
  });

  document.addEventListener("fullscreenchange", function () {
    if (!document.fullscreenElement && rootEl) {
      rootEl.classList.remove("plan-view--fullscreen");
    }
    setTimeout(fitStage, 80);
  });

  document.getElementById("btn-add-marker")?.addEventListener("click", function () {
    if (!guardPlacementsReadyForAdd()) return;
    let x = canvas.getWidth() / 2;
    let y = canvas.getHeight() / 2;
    if (typeof canvas.getVpCenter === "function") {
      const p = canvas.getVpCenter();
      x = p.x;
      y = p.y;
    }
    const g = markerGroupFromRow({
      id: null,
      pos_x: x,
      pos_y: y,
      label: "Nueva zona",
      item_type: "zona",
      meta: { count1: 0, count2: 0 },
    });
    canvas.add(g);
    bumpPlacementLocalMutation();
    if (barrasMode) {
      pushBarrasHistory({
        type: "create",
        payload: { obj: g, snapshot: snapshotBarrasObject(g) },
      });
    }
    canvas.setActiveObject(g);
    canvas.requestRenderAll();
    tool = "select";
    applyToolMode();
    syncInspectorFromSelection();
    schedulePlacementsSave();
  });

  window.addEventListener(
    "resize",
    function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(fitStage, 120);
    },
    { passive: true }
  );

  setEmptyVisible(!cfg.hasImage);

  fitStage();

  if (cfg.hasImage && cfg.imageUrl) {
    applyBackground(cfg.imageUrl, function () {
      fitStage();
      runInitialPlacementsFetch();
    });
  } else {
    setStatus("Sube un plano para habilitar el fondo.");
    fitStage();
    runInitialPlacementsFetch();
  }

  applyToolMode();
  wireBarraFormaTipoModal();
  wireDuctFormaTipoModal();
  updateInstalacionPopoverEyeUI();
  hideInspector();
  syncPlanViewportClasses();
  window.addEventListener("resize", syncPlanViewportClasses, { passive: true });
  window.addEventListener("orientationchange", syncPlanViewportClasses, { passive: true });
  bindPaletteTapToPlace();
  bindAdminCatalogClickDelegate();
  ensurePaletteDropLayerElement();
  resetCatalogInteractionState();
  bindMousePaletteDrag();
  bindAdminCatalogChipHandlers();
  bindCanvasTapPlace();

  window.__OBRA_PLAN_ACCESS = {
    role: String((cfg && cfg.authRole) || ""),
    isPlanAdmin: !!(cfg && cfg.isPlanAdmin),
    canEditCatalog: isPlanAdminEditor(),
    canDragFromCatalog: shouldBindCatalogPointerDrag(),
    placementVersion: window.__OBRA_PLAN_PLACEMENT_V,
  };
  if (!isPlanAdminEditor() && !shouldBindCatalogPointerDrag()) {
    const roleLabel = String((cfg && cfg.authRole) || "desconocido");
    setStatus(
      "Sin permiso para añadir piezas (rol: " +
        roleLabel +
        "). Solo el rol admin puede arrastrar desde el catálogo."
    );
  }

  /* Panel flotante: gestionar / subir plano (solo admin; cerrado no bloquea el lienzo). */
  var manageBackdrop = document.getElementById("plan-manage-backdrop");
  var managePanel = document.getElementById("plan-manage-panel");
  if (manageBackdrop && managePanel && !managePanel.classList.contains("plan-manage-panel--open")) {
    manageBackdrop.classList.remove("is-open");
    manageBackdrop.setAttribute("aria-hidden", "true");
  }
  var openManageBtn = document.getElementById("plan-btn-open-manage");
  var closeManageBtn = document.getElementById("plan-manage-close");
  var pickFileBtn = document.getElementById("plan-pick-file");
  var floorplanFileInput = document.getElementById("floorplan-file");

  function openManagePanel() {
    if (window.__OBRA_PLAN_MANAGE && typeof window.__OBRA_PLAN_MANAGE.open === "function") {
      window.__OBRA_PLAN_MANAGE.open();
      return;
    }
    if (!managePanel || !openManageBtn) return;
    if (manageBackdrop) {
      manageBackdrop.classList.add("is-open");
      manageBackdrop.setAttribute("aria-hidden", "false");
    }
    managePanel.classList.add("plan-manage-panel--open");
    managePanel.setAttribute("aria-hidden", "false");
    openManageBtn.setAttribute("aria-expanded", "true");
    rootEl?.classList.add("plan-view--manage-open");
    if (closeManageBtn) closeManageBtn.focus();
  }

  function closeManagePanel() {
    if (window.__OBRA_PLAN_MANAGE && typeof window.__OBRA_PLAN_MANAGE.close === "function") {
      window.__OBRA_PLAN_MANAGE.close();
      return;
    }
    if (!managePanel || !openManageBtn) return;
    if (manageBackdrop) {
      manageBackdrop.classList.remove("is-open");
      manageBackdrop.setAttribute("aria-hidden", "true");
    }
    managePanel.classList.remove("plan-manage-panel--open");
    managePanel.setAttribute("aria-hidden", "true");
    openManageBtn.setAttribute("aria-expanded", "false");
    rootEl?.classList.remove("plan-view--manage-open");
  }

  function bindManageOpenButton() {
    if (!openManageBtn) {
      return;
    }
    openManageBtn.addEventListener(
      "click",
      function (e) {
        e.preventDefault();
        e.stopPropagation();
        openManagePanel();
      },
      true
    );
    openManageBtn.addEventListener(
      "touchend",
      function (e) {
        e.preventDefault();
        e.stopPropagation();
        openManagePanel();
      },
      { passive: false, capture: true }
    );
  }

  bindManageOpenButton();
  closeManageBtn?.addEventListener("click", function () {
    closeManagePanel();
  });
  manageBackdrop?.addEventListener("click", function () {
    closeManagePanel();
  });
  function isBarrasPopoverOpen() {
    return barrasPopover && !barrasPopover.hidden;
  }

  function isEquiposPopoverOpen() {
    return equiposPopover && !equiposPopover.hidden;
  }

  function isRepetidoresPopoverOpen() {
    return repetidoresPopover && !repetidoresPopover.hidden;
  }

  function setBarrasPopoverOpen(open) {
    if (!barrasPopover) return;
    barrasPopover.hidden = !open;
    const exp = open ? "true" : "false";
    barrasPaletteBtn?.setAttribute("aria-expanded", exp);
    barrasPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (equiposPopover) equiposPopover.hidden = true;
      equiposPaletteBtn?.setAttribute("aria-expanded", "false");
      equiposPaletteBtn?.classList.remove("is-active");
      if (repetidoresPopover) repetidoresPopover.hidden = true;
      repetidoresPaletteBtn?.setAttribute("aria-expanded", "false");
      repetidoresPaletteBtn?.classList.remove("is-active");
      setInstalacionPopoverOpen(false);
      setRedPopoverOpen(false);
      setCctvPopoverOpen(false);
    }
  }

  function setEquiposPopoverOpen(open) {
    if (!equiposPopover) return;
    equiposPopover.hidden = !open;
    const exp = open ? "true" : "false";
    equiposPaletteBtn?.setAttribute("aria-expanded", exp);
    equiposPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (barrasPopover) barrasPopover.hidden = true;
      barrasPaletteBtn?.setAttribute("aria-expanded", "false");
      barrasPaletteBtn?.classList.remove("is-active");
      if (repetidoresPopover) repetidoresPopover.hidden = true;
      repetidoresPaletteBtn?.setAttribute("aria-expanded", "false");
      repetidoresPaletteBtn?.classList.remove("is-active");
      setInstalacionPopoverOpen(false);
      setRedPopoverOpen(false);
      setCctvPopoverOpen(false);
    }
  }

  function setRepetidoresPopoverOpen(open) {
    if (!repetidoresPopover) return;
    repetidoresPopover.hidden = !open;
    const exp = open ? "true" : "false";
    repetidoresPaletteBtn?.setAttribute("aria-expanded", exp);
    repetidoresPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (barrasPopover) barrasPopover.hidden = true;
      barrasPaletteBtn?.setAttribute("aria-expanded", "false");
      barrasPaletteBtn?.classList.remove("is-active");
      if (equiposPopover) equiposPopover.hidden = true;
      equiposPaletteBtn?.setAttribute("aria-expanded", "false");
      equiposPaletteBtn?.classList.remove("is-active");
      setInstalacionPopoverOpen(false);
      setRedPopoverOpen(false);
      setCctvPopoverOpen(false);
    }
  }

  function isInstalacionPopoverOpen() {
    return instalacionPopover && !instalacionPopover.hidden;
  }

  function setInstalacionPopoverOpen(open) {
    if (!instalacionPopover) return;
    instalacionPopover.hidden = !open;
    const exp = open ? "true" : "false";
    instalacionPaletteBtn?.setAttribute("aria-expanded", exp);
    instalacionPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (barrasPopover) barrasPopover.hidden = true;
      barrasPaletteBtn?.setAttribute("aria-expanded", "false");
      barrasPaletteBtn?.classList.remove("is-active");
      if (equiposPopover) equiposPopover.hidden = true;
      equiposPaletteBtn?.setAttribute("aria-expanded", "false");
      equiposPaletteBtn?.classList.remove("is-active");
      if (repetidoresPopover) repetidoresPopover.hidden = true;
      repetidoresPaletteBtn?.setAttribute("aria-expanded", "false");
      repetidoresPaletteBtn?.classList.remove("is-active");
      setRedPopoverOpen(false);
      setCctvPopoverOpen(false);
    }
  }

  function isRedPopoverOpen() {
    return redPopover && !redPopover.hidden;
  }

  function setRedPopoverOpen(open) {
    if (!redPopover) return;
    redPopover.hidden = !open;
    const exp = open ? "true" : "false";
    redPaletteBtn?.setAttribute("aria-expanded", exp);
    redPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (barrasPopover) barrasPopover.hidden = true;
      barrasPaletteBtn?.setAttribute("aria-expanded", "false");
      barrasPaletteBtn?.classList.remove("is-active");
      if (equiposPopover) equiposPopover.hidden = true;
      equiposPaletteBtn?.setAttribute("aria-expanded", "false");
      equiposPaletteBtn?.classList.remove("is-active");
      if (repetidoresPopover) repetidoresPopover.hidden = true;
      repetidoresPaletteBtn?.setAttribute("aria-expanded", "false");
      repetidoresPaletteBtn?.classList.remove("is-active");
      setInstalacionPopoverOpen(false);
      setCctvPopoverOpen(false);
    }
  }

  function isCctvPopoverOpen() {
    return cctvPopover && !cctvPopover.hidden;
  }

  function setCctvPopoverOpen(open) {
    if (!cctvPopover) return;
    cctvPopover.hidden = !open;
    const exp = open ? "true" : "false";
    cctvPaletteBtn?.setAttribute("aria-expanded", exp);
    cctvPaletteBtn?.classList.toggle("is-active", open);
    if (open) {
      if (barrasPopover) barrasPopover.hidden = true;
      barrasPaletteBtn?.setAttribute("aria-expanded", "false");
      barrasPaletteBtn?.classList.remove("is-active");
      if (equiposPopover) equiposPopover.hidden = true;
      equiposPaletteBtn?.setAttribute("aria-expanded", "false");
      equiposPaletteBtn?.classList.remove("is-active");
      if (repetidoresPopover) repetidoresPopover.hidden = true;
      repetidoresPaletteBtn?.setAttribute("aria-expanded", "false");
      repetidoresPaletteBtn?.classList.remove("is-active");
      setInstalacionPopoverOpen(false);
      setRedPopoverOpen(false);
    }
  }

  function closeCatalogPopovers(forceClose) {
    if (isPlanAdminEditor() && !prefersPaletteTapToPlace() && !forceClose) {
      return;
    }
    setBarrasPopoverOpen(false);
    setEquiposPopoverOpen(false);
    setRepetidoresPopoverOpen(false);
    setInstalacionPopoverOpen(false);
    setRedPopoverOpen(false);
    setCctvPopoverOpen(false);
  }

  window.__OBRA_PLAN_PALETTE = {
    closeAll: function (forceClose) {
      closeCatalogPopovers(!!forceClose);
    },
  };
  if (window.__OBRA_PLAN_PALETTE_FALLBACK && typeof window.__OBRA_PLAN_PALETTE_FALLBACK.wire === "function") {
    window.__OBRA_PLAN_PALETTE_FALLBACK.wire();
  }

  document.getElementById("plan-barras-toggle-visible")?.addEventListener("click", toggleBarrasLayerFromUi);
  document.getElementById("cableado-barras-toggle-visible")?.addEventListener("click", toggleBarrasLayerFromUi);
  document.getElementById("ducteria-barras-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleBarrasLayerFromUi(e);
  });

  function toggleEquiposLayerFromUi() {
    planEquiposLayerVisible = !planEquiposLayerVisible;
    syncPlanEquiposVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(
      planEquiposLayerVisible
        ? "Equipos POS (no repetidores) visibles en el plano."
        : "Equipos POS (no repetidores) ocultos (siguen al guardar)."
    );
  }

  function toggleRepetidoresLayerFromUi() {
    planRepetidoresLayerVisible = !planRepetidoresLayerVisible;
    syncPlanRepetidoresVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(
      planRepetidoresLayerVisible
        ? "Equipos WiFi visibles en el plano."
        : "Equipos WiFi ocultos (siguen al guardar)."
    );
  }

  document.getElementById("plan-equipos-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquiposLayerFromUi();
  });

  document.getElementById("duct-equipos-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquiposLayerFromUi();
  });

  document.getElementById("barras-equipos-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquiposLayerFromUi();
  });

  document.getElementById("ducteria-equipos-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquiposLayerFromUi();
  });

  document.getElementById("plan-repetidores-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleRepetidoresLayerFromUi();
  });

  document.getElementById("duct-repetidores-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleRepetidoresLayerFromUi();
  });

  document.getElementById("barras-repetidores-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleRepetidoresLayerFromUi();
  });

  document.getElementById("ducteria-repetidores-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleRepetidoresLayerFromUi();
  });

  function toggleInstalacionPopoverLayersFromUi() {
    if (ductStudio) {
      planMaterialDucteriaLayerVisible = !planMaterialDucteriaLayerVisible;
      syncPlanMaterialDucteriaVisibilityFromFlag();
      finalizeDuctStudioAfterPlacementSync();
      canvas.requestRenderAll();
      setStatus(
        planMaterialDucteriaLayerVisible
          ? "Material de ductería visible en el plano."
          : "Material de ductería oculto (sigue al guardar)."
      );
      return;
    }
    const bothOn =
      planEquipoInstalacionLayerVisible && planEquipoCctvLayerVisible && planMaterialDucteriaLayerVisible;
    const next = !bothOn;
    planEquipoInstalacionLayerVisible = next;
    planEquipoCctvLayerVisible = next;
    planMaterialDucteriaLayerVisible = next;
    syncPlanEquipoInstalacionVisibilityFromFlag();
    syncPlanMaterialDucteriaVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(
      next
        ? "Material de ductería, equipos de red y CCTV visibles en el plano."
        : "Material de ductería, equipos de red y CCTV ocultos (siguen al guardar)."
    );
  }

  document.getElementById("plan-instalacion-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleInstalacionPopoverLayersFromUi();
  });

  function toggleEquipoCctvLayerFromUi() {
    planEquipoCctvLayerVisible = !planEquipoCctvLayerVisible;
    syncPlanEquipoInstalacionVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(
      planEquipoCctvLayerVisible
        ? "Equipos CCTV visibles en el plano."
        : "Equipos CCTV ocultos (siguen al guardar)."
    );
  }

  function toggleEquipoRedLayerFromUi() {
    planEquipoInstalacionLayerVisible = !planEquipoInstalacionLayerVisible;
    syncPlanEquipoInstalacionVisibilityFromFlag();
    if (ductStudio || cableadoStudio) {
      finalizeDuctStudioAfterPlacementSync();
    }
    canvas.requestRenderAll();
    setStatus(
      planEquipoInstalacionLayerVisible
        ? "Equipos de red visibles en el plano."
        : "Equipos de red ocultos (siguen al guardar)."
    );
  }

  document.getElementById("plan-red-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquipoRedLayerFromUi();
  });

  document.getElementById("plan-cctv-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquipoCctvLayerFromUi();
  });

  document.getElementById("duct-cctv-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquipoCctvLayerFromUi();
  });

  document.getElementById("barras-cctv-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquipoCctvLayerFromUi();
  });

  document.getElementById("ducteria-cctv-toggle-visible")?.addEventListener("click", function (e) {
    e.stopPropagation();
    toggleEquipoCctvLayerFromUi();
  });

  document.addEventListener("dragstart", handleDocumentPaletteDragStart, true);

  document.addEventListener(
    "mouseup",
    function (e) {
      paletteChipPointerDown = false;
      if (paletteCanvasDrag && paletteCanvasDrag.armed) {
        return;
      }
      if (draggingFromPalette || pendingPaletteDropPayload) {
        return;
      }
      if (!tapPlacePending) {
        return;
      }
      if (paletteDropHandled) {
        return;
      }
      if (!isPointerOverPlanCanvas(e)) {
        return;
      }
      if (barrasMode && barrasDrawKind && tool === "select") {
        return;
      }
      if (!guardPlacementsReadyForAdd()) {
        return;
      }
      const pendingUp = tapPlacePending;
      if (
        cableadoStudio ||
        (ductStudio &&
          pendingUp.kind !== "equipoInstalacion" &&
          pendingUp.kind !== "materialDucteria")
      ) {
        clearTapPlacePending();
        return;
      }
      let pUp;
      try {
        pUp = canvasPointerFromEvent(e);
      } catch (ePtrUp) {
        return;
      }
      if (!pUp) {
        return;
      }
      clearTapPlacePending();
      placePalettePending(pendingUp, pUp.x, pUp.y);
      closeCatalogPopovers(true);
      setStatus("");
      canvas.requestRenderAll();
    },
    true
  );

  /** Dejar que `drop` en el lienzo corra antes: en algunos navegadores `dragend` puede ir primero. */
  document.addEventListener("dragend", function () {
    window.setTimeout(function () {
      if (paletteDropHandled) {
        return;
      }
      resetPaletteDragUi();
      if (!tapPlacePending) {
        setStatus("");
      }
    }, 120);
  });

  window.addEventListener("blur", resetPaletteDragUi);

  function parsePaletteDropPayload(dt) {
    const raw = dt.getData("text/plain");
    if (!raw) return null;
    try {
      const p = JSON.parse(raw);
      if (p && p.k === "obraBarra" && p.id) {
        return { kind: "barra", id: Number(p.id), name: String(p.name || "") };
      }
      if (p && p.k === "obraEquipo" && p.id) {
        const isR = p.r === 1 || p.r === true || p.r === "1";
        return {
          kind: "equipo",
          id: Number(p.id),
          name: String(p.name || ""),
          isRepeater: !!isR,
        };
      }
      if (p && p.k === "obraEquipoInstalacion" && p.id) {
        const isCctv = p.cctv === 1 || p.cctv === true || p.cctv === "1";
        return {
          kind: "equipoInstalacion",
          id: Number(p.id),
          name: String(p.name || ""),
          isCctv: !!isCctv,
        };
      }
      if (p && p.k === "obraMaterialDucteria" && p.id != null && String(p.id) !== "") {
        const mid = Number(p.id);
        if (!Number.isFinite(mid) || mid <= 0) return null;
        return { kind: "materialDucteria", id: mid, name: String(p.name || "") };
      }
    } catch (err) {
      return null;
    }
    return null;
  }

  function addBarraAtCanvasPoint(px, py, barraId, barraName) {
    if (!guardPlacementsReadyForAdd()) return;
    if (!planBarrasLayerVisible) {
      planBarrasLayerVisible = true;
      syncPlanBarrasVisibilityFromFlag();
    }
    const cat = barraCatalogRow(barraId);
    const ib = cat ? String(cat.icon_bootstrap || "").trim() : "";
    const isv = cat ? String(cat.icon_svg || "").trim() : "";
    const g = barraGroupFromRow({
      id: null,
      pos_x: px,
      pos_y: py,
      item_type: "barra",
      label: barraName,
      meta: {
        barra_id: barraId,
        barra_name: barraName,
        barra_icon_bootstrap: ib,
        barra_icon_svg: isv,
      },
    });
    canvas.add(g);
    bumpPlacementLocalMutation();
    if (barrasMode) {
      pushBarrasHistory({
        type: "create",
        payload: { obj: g, snapshot: snapshotBarrasObject(g) },
      });
    }
    canvas.setActiveObject(g);
    canvas.requestRenderAll();
    tool = "select";
    applyToolMode();
    syncInspectorFromSelection();
    schedulePlacementsSave();
  }

  function addEquipoAtCanvasPoint(px, py, equipoId, equipoName, isRepeater) {
    if (!guardPlacementsReadyForAdd()) return;
    const rep = !!isRepeater;
    if (rep) {
      if (!planRepetidoresLayerVisible) {
        planRepetidoresLayerVisible = true;
        syncPlanRepetidoresVisibilityFromFlag();
      }
    } else {
      if (!planEquiposLayerVisible) {
        planEquiposLayerVisible = true;
        syncPlanEquiposVisibilityFromFlag();
      }
    }
    const cat = equipoCatalogRow(equipoId);
    const ib = cat ? String(cat.icon_bootstrap || "").trim() : "";
    const isv = cat ? String(cat.icon_svg || "").trim() : "";
    const g = equipoGroupFromRow({
      id: null,
      pos_x: px,
      pos_y: py,
      item_type: "equipo",
      label: equipoName,
      meta: {
        equipo_id: equipoId,
        equipo_name: equipoName,
        equipo_icon_bootstrap: ib,
        equipo_icon_svg: isv,
        equipo_is_repetidor: rep ? 1 : 0,
        placement_pivot: "top",
      },
    });
    canvas.add(g);
    bumpPlacementLocalMutation();
    canvas.setActiveObject(g);
    canvas.requestRenderAll();
    tool = "select";
    applyToolMode();
    syncInspectorFromSelection();
    schedulePlacementsSave();
  }

  function addEquipoInstalacionAtCanvasPoint(px, py, equipoId, equipoName, isCctv) {
    if (!guardPlacementsReadyForAdd()) return;
    const cctv = !!isCctv;
    if (cctv) {
      if (!planEquipoCctvLayerVisible) {
        planEquipoCctvLayerVisible = true;
        syncPlanEquipoInstalacionVisibilityFromFlag();
      }
    } else if (!planEquipoInstalacionLayerVisible) {
      planEquipoInstalacionLayerVisible = true;
      syncPlanEquipoInstalacionVisibilityFromFlag();
    }
    const cat = equipoCatalogRow(equipoId);
    const ib = cat ? String(cat.icon_bootstrap || "").trim() : "";
    const isv = cat ? String(cat.icon_svg || "").trim() : "";
    const g = equipoInstalacionGroupFromRow({
      id: null,
      pos_x: px,
      pos_y: py,
      item_type: "equipo_instalacion",
      label: equipoName,
      meta: {
        equipo_id: equipoId,
        equipo_name: equipoName,
        equipo_icon_bootstrap: ib,
        equipo_icon_svg: isv,
        placement_pivot: "top",
        equipo_is_instalacion: cctv ? 0 : 1,
        equipo_is_cctv: cctv ? 1 : 0,
      },
    });
    canvas.add(g);
    bumpPlacementLocalMutation();
    canvas.setActiveObject(g);
    canvas.requestRenderAll();
    tool = "select";
    applyToolMode();
    syncInspectorFromSelection();
    schedulePlacementsSave();
  }

  function addMaterialDucteriaAtCanvasPoint(px, py, ductTypeId, ductTypeName) {
    if (!guardPlacementsReadyForAdd()) return;
    if (!planMaterialDucteriaLayerVisible) {
      planMaterialDucteriaLayerVisible = true;
      syncPlanMaterialDucteriaVisibilityFromFlag();
    }
    const cat = materialDucteriaCatalogRow(ductTypeId);
    const isv = cat ? String(cat.icon_svg || "").trim() : "";
    const col = cat ? String(cat.color || "").trim() : "";
    const g = materialDucteriaGroupFromRow({
      id: null,
      pos_x: px,
      pos_y: py,
      item_type: "material_ducteria",
      label: ductTypeName,
      meta: {
        duct_type_id: ductTypeId,
        duct_type_name: ductTypeName,
        duct_type_color: col,
        duct_type_icon_svg: isv,
        placement_pivot: "top",
      },
    });
    canvas.add(g);
    bumpPlacementLocalMutation();
    canvas.setActiveObject(g);
    canvas.requestRenderAll();
    tool = "select";
    applyToolMode();
    syncInspectorFromSelection();
    schedulePlacementsSave();
  }

  function isPlanCoarsePointer() {
    try {
      return !!(window.matchMedia && window.matchMedia("(pointer: coarse)").matches);
    } catch (eTap) {
      return false;
    }
  }

  /** Dispositivo con pantalla táctil (incluye iPad que a veces reporta pointer:fine). */
  function isPlanTouchCapable() {
    if (navigator.maxTouchPoints > 0) {
      return true;
    }
    try {
      return window.matchMedia("(hover: none)").matches;
    } catch (eHover) {
      return false;
    }
  }

  function isPlanTabletViewport() {
    return window.innerWidth <= PLAN_TABLET_MAX_WIDTH;
  }

  function syncPlanViewportClasses() {
    if (!rootEl) {
      return;
    }
    rootEl.classList.toggle("plan-view--tablet", isPlanTabletViewport());
    rootEl.classList.toggle(
      "plan-view--coarse-pointer",
      isPlanCoarsePointer() || isPlanTouchCapable()
    );
    ensurePaletteChipsDraggable();
    syncPlanSmartphoneViewer();
  }

  let pinchZoomState = null;
  let smartphonePinchBound = false;

  function isPlanSmartphoneViewport() {
    return window.innerWidth <= PLAN_SMARTPHONE_MAX_WIDTH;
  }

  function shouldActivateSmartphoneViewer() {
    return (
      planSmartphoneViewerEnabled &&
      planEditorReadOnly &&
      !planInstaladorRequestMode &&
      !ductStudio &&
      !cableadoStudio &&
      !inventoryMode &&
      !barrasMode &&
      isPlanSmartphoneViewport()
    );
  }

  function bindSmartphonePinchZoom() {
    if (smartphonePinchBound) {
      return;
    }
    const el = canvas.upperCanvasEl || canvas.lowerCanvasEl;
    if (!el) {
      return;
    }
    smartphonePinchBound = true;

    el.addEventListener(
      "touchstart",
      function (e) {
        if (!planSmartphoneActive || !cfg.hasImage) {
          return;
        }
        if (e.touches.length === 2) {
          const t0 = e.touches[0];
          const t1 = e.touches[1];
          const dist = Math.hypot(t1.clientX - t0.clientX, t1.clientY - t0.clientY);
          if (dist < 6) {
            return;
          }
          pinchZoomState = {
            dist: dist,
            zoom: canvas.getZoom(),
            cx: (t0.clientX + t1.clientX) / 2,
            cy: (t0.clientY + t1.clientY) / 2,
          };
          e.preventDefault();
        }
      },
      { passive: false }
    );

    el.addEventListener(
      "touchmove",
      function (e) {
        if (!planSmartphoneActive || !cfg.hasImage || !pinchZoomState || e.touches.length < 2) {
          return;
        }
        const t0 = e.touches[0];
        const t1 = e.touches[1];
        const dist = Math.hypot(t1.clientX - t0.clientX, t1.clientY - t0.clientY);
        if (!dist) {
          return;
        }
        e.preventDefault();
        let z = pinchZoomState.zoom * (dist / pinchZoomState.dist);
        z = Math.max(0.25, Math.min(5, z));
        const rect = el.getBoundingClientRect();
        const px = pinchZoomState.cx - rect.left;
        const py = pinchZoomState.cy - rect.top;
        canvas.zoomToPoint(new fabric.Point(px, py), z);
      },
      { passive: false }
    );

    function clearPinch() {
      pinchZoomState = null;
    }

    el.addEventListener("touchend", clearPinch, { passive: true });
    el.addEventListener("touchcancel", clearPinch, { passive: true });
  }

  function applySmartphoneViewerMode(active) {
    planSmartphoneActive = active;
    if (rootEl) {
      rootEl.classList.toggle("plan-view--smartphone-viewer", active);
    }

    if (active) {
      clearTapPlacePending();
      tool = "pan";
      canvas.selection = false;
      try {
        canvas.discardActiveObject();
      } catch (eDisc) {
        /* ignore */
      }
      document.querySelectorAll("[data-plan-tool]").forEach(function (b) {
        b.classList.toggle("plan-tool--active", b.getAttribute("data-plan-tool") === "pan");
      });
      applyToolMode();
      syncPlanBarrasVisibilityFromFlag();
      syncPlanEquiposVisibilityFromFlag();
      syncPlanRepetidoresVisibilityFromFlag();
      syncPlanEquipoInstalacionVisibilityFromFlag();
      syncPlanMaterialDucteriaVisibilityFromFlag();
      applyPlanEditorReadOnlyInteractionLocks();
      hideInspector();
      bindSmartphonePinchZoom();
      try {
        if (canvas.upperCanvasEl) {
          canvas.upperCanvasEl.style.touchAction = "none";
        }
        if (canvas.lowerCanvasEl) {
          canvas.lowerCanvasEl.style.touchAction = "none";
        }
      } catch (eTouch) {
        /* ignore */
      }
      const hintEl = document.getElementById("plan-smartphone-hint");
      if (hintEl) {
        hintEl.hidden = false;
      }
      setStatus("Vista solo lectura: pellizca para zoom, arrastra para mover.");
    } else {
      const hintEl = document.getElementById("plan-smartphone-hint");
      if (hintEl) {
        hintEl.hidden = true;
      }
      pinchZoomState = null;
      canvas.selection = !planEditorReadOnly || canUseInstaladorPlacementRequest();
      if (canUseInstaladorPlacementRequest()) {
        syncInstaladorRequestInteractivity();
      } else if (planEditorReadOnly) {
        applyPlanEditorReadOnlyInteractionLocks();
      } else {
        syncPlanBarrasVisibilityFromFlag();
        syncPlanEquiposVisibilityFromFlag();
        syncPlanRepetidoresVisibilityFromFlag();
        syncPlanEquipoInstalacionVisibilityFromFlag();
        syncPlanMaterialDucteriaVisibilityFromFlag();
      }
      applyToolMode();
      setStatus("");
    }
    canvas.requestRenderAll();
  }

  function syncPlanSmartphoneViewer() {
    if (!planSmartphoneViewerEnabled) {
      return;
    }
    const next = shouldActivateSmartphoneViewer();
    if (next === planSmartphoneActive) {
      return;
    }
    applySmartphoneViewerMode(next);
  }

  function clearTapPlacePending() {
    tapPlacePending = null;
    chipPlaceArmSuppressClickUntil = 0;
    hidePaletteDropLayer();
    if (rootEl) {
      rootEl.classList.remove("plan-view--place-armed");
    }
    document.querySelectorAll(".plan-barras-chip--tap-armed").forEach(function (el) {
      el.classList.remove("plan-barras-chip--tap-armed");
    });
  }

  function setTapPlaceStatus() {
    if (!tapPlacePending) return;
    const k = tapPlacePending.kind;
    let noun = "pieza";
    if (k === "barra") noun = "barra";
    else if (k === "equipo") noun = tapPlacePending.isRepeater ? "repetidor" : "equipo";
    else if (k === "equipoInstalacion")
      noun = tapPlacePending.isCctv ? "equipo CCTV" : "equipo de red";
    else if (k === "materialDucteria") noun = "material";
    setStatus(
      "Pieza elegida: haz clic en el plano (fuera del catálogo) para colocar el " +
        noun +
        ". Esc cancela."
    );
  }

  function armTapPlaceFromChip(chip, pending) {
    if (!chip || !pending) return;
    clearTapPlacePending();
    tapPlacePending = pending;
    chipPlaceArmSuppressClickUntil = Date.now() + 450;
    chip.classList.add("plan-barras-chip--tap-armed");
    if (rootEl) {
      rootEl.classList.add("plan-view--place-armed");
    }
    /* Sin capa full-screen aquí: bloqueaba scroll y clics del catálogo (z-index > popover). */
    hidePaletteDropLayer();
    setTapPlaceStatus();
  }

  function sameTapPlacePending(kind, id, isRepeaterOpt) {
    if (!tapPlacePending || tapPlacePending.kind !== kind) return false;
    if (Number(tapPlacePending.id) !== Number(id)) return false;
    if (kind === "equipo") {
      const r = !!tapPlacePending.isRepeater;
      const want = !!isRepeaterOpt;
      return r === want;
    }
    if (kind === "equipoInstalacion") {
      const c = !!tapPlacePending.isCctv;
      const want = !!isRepeaterOpt;
      return c === want;
    }
    return true;
  }

  function bindPaletteTapToPlace() {
    if (!rootEl) return;
    syncPlanViewportClasses();
    ensurePaletteChipsDraggable();
    if (!paletteTapPlaceEnabled()) {
      return;
    }
    if (rootEl.dataset.obraPaletteTapBound === "1") {
      return;
    }
    rootEl.dataset.obraPaletteTapBound = "1";

    barrasListEl &&
      barrasListEl.addEventListener("click", function (e) {
        e.stopPropagation();
        if (planSmartphoneActive) {
          return;
        }
        const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip") : null;
        if (!chip || !barrasListEl.contains(chip)) return;
        if (chip.classList.contains("plan-barras-chip--equipo")) return;
        const id = parseInt(String(chip.getAttribute("data-barra-id") || "0"), 10);
        if (!(id > 0)) return;
        const name = String(chip.getAttribute("data-barra-name") || "");
        handlePaletteChipPlaceClick(chip, { kind: "barra", id: id, name: name }, function () {
          return sameTapPlacePending("barra", id);
        });
      });

    equiposListEl &&
      equiposListEl.addEventListener("click", function (e) {
        if (Date.now() < paletteClickSuppressUntil) {
          return;
        }
        e.stopPropagation();
        const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip--equipo") : null;
        if (!chip || !equiposListEl.contains(chip)) return;
        const id = parseInt(String(chip.getAttribute("data-equipo-id") || "0"), 10);
        if (!(id > 0)) return;
        const name = String(chip.getAttribute("data-equipo-name") || "");
        handlePaletteChipPlaceClick(
          chip,
          { kind: "equipo", id: id, name: name, isRepeater: false },
          function () {
            return sameTapPlacePending("equipo", id, false);
          }
        );
      });

    repetidoresListEl &&
      repetidoresListEl.addEventListener("click", function (e) {
        if (Date.now() < paletteClickSuppressUntil) {
          return;
        }
        e.stopPropagation();
        const chip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip--equipo") : null;
        if (!chip || !repetidoresListEl.contains(chip)) return;
        const id = parseInt(String(chip.getAttribute("data-equipo-id") || "0"), 10);
        if (!(id > 0)) return;
        const name = String(chip.getAttribute("data-equipo-name") || "");
        handlePaletteChipPlaceClick(
          chip,
          { kind: "equipo", id: id, name: name, isRepeater: true },
          function () {
            return sameTapPlacePending("equipo", id, true);
          }
        );
      });

    instalacionPopoverListEl &&
      instalacionPopoverListEl.addEventListener("click", function (e) {
        e.stopPropagation();
        const instChip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip--equipo-instalacion") : null;
        if (instChip && instalacionPopoverListEl.contains(instChip)) {
          const id = parseInt(String(instChip.getAttribute("data-equipo-id") || "0"), 10);
          if (!(id > 0)) return;
          const name = String(instChip.getAttribute("data-equipo-name") || "");
          const isCctv = String(instChip.getAttribute("data-equipo-cctv") || "") === "1";
          handlePaletteChipPlaceClick(
            instChip,
            { kind: "equipoInstalacion", id: id, name: name, isCctv: isCctv },
            function () {
              return sameTapPlacePending("equipoInstalacion", id, isCctv);
            }
          );
          return;
        }
        const matChip = e.target && e.target.closest ? e.target.closest(".plan-barras-chip--material-ducteria") : null;
        if (!matChip || !instalacionPopoverListEl.contains(matChip)) return;
        const mid = parseInt(String(matChip.getAttribute("data-duct-type-id") || "0"), 10);
        if (!(mid > 0)) return;
        const mname = String(matChip.getAttribute("data-duct-type-name") || "");
        handlePaletteChipPlaceClick(
          matChip,
          { kind: "materialDucteria", id: mid, name: mname },
          function () {
            return sameTapPlacePending("materialDucteria", mid);
          }
        );
      });

    redListEl?.addEventListener("click", function (e) {
      e.stopPropagation();
      const instChip =
        e.target && e.target.closest ? e.target.closest(".plan-barras-chip--equipo-instalacion") : null;
      if (!instChip || !redListEl.contains(instChip)) return;
      const id = parseInt(String(instChip.getAttribute("data-equipo-id") || "0"), 10);
      if (!(id > 0)) return;
      const name = String(instChip.getAttribute("data-equipo-name") || "");
      handlePaletteChipPlaceClick(
        instChip,
        { kind: "equipoInstalacion", id: id, name: name, isCctv: false },
        function () {
          return sameTapPlacePending("equipoInstalacion", id, false);
        }
      );
    });

    cctvListEl?.addEventListener("click", function (e) {
      if (Date.now() < paletteClickSuppressUntil) {
        return;
      }
      e.stopPropagation();
      const instChip =
        e.target && e.target.closest ? e.target.closest(".plan-barras-chip--equipo-instalacion") : null;
      if (!instChip || !cctvListEl.contains(instChip)) return;
      const id = parseInt(String(instChip.getAttribute("data-equipo-id") || "0"), 10);
      if (!(id > 0)) return;
      const name = String(instChip.getAttribute("data-equipo-name") || "");
      const isCctv = String(instChip.getAttribute("data-equipo-cctv") || "") === "1";
      handlePaletteChipPlaceClick(
        instChip,
        { kind: "equipoInstalacion", id: id, name: name, isCctv: isCctv },
        function () {
          return sameTapPlacePending("equipoInstalacion", id, isCctv);
        }
      );
    });

    /* Colocación en el lienzo: bindCanvasTapPlace() + canvas.on("mouse:down"). */
  }

  function onPaletteDragOver(e) {
    const hasObraPayload = !!(draggingFromPalette || pendingPaletteDropPayload);
    let hasPlain = false;
    try {
      if (e.dataTransfer && e.dataTransfer.types) {
        for (let i = 0; i < e.dataTransfer.types.length; i++) {
          if (e.dataTransfer.types[i] === "text/plain") {
            hasPlain = true;
            break;
          }
        }
      }
    } catch (eTypes) {
      /* ignore */
    }
    if (!hasObraPayload && !hasPlain) {
      return;
    }
    e.preventDefault();
    if (e.dataTransfer) {
      e.dataTransfer.dropEffect = "copy";
    }
  }

  function onPaletteDragEnter(e) {
    onPaletteDragOver(e);
  }

  let paletteDropHandled = false;

  function onPaletteDrop(e) {
    if (paletteDropHandled) return;
    let parsed = parsePaletteDropPayload(e.dataTransfer);
    if (!parsed && pendingPaletteDropPayload) {
      try {
        parsed = parsePaletteDropPayload({
          getData: function (type) {
            if (type === "text/plain") {
              return pendingPaletteDropPayload;
            }
            return "";
          },
        });
      } catch (errDrop) {
        parsed = null;
      }
    }
    if (!parsed) return;
    if (cableadoStudio) {
      e.preventDefault();
      clearPaletteDragState();
      return;
    }
    if (
      ductStudio &&
      parsed.kind !== "equipoInstalacion" &&
      parsed.kind !== "materialDucteria"
    ) {
      return;
    }
    if (!isPointerOverPlanCanvas(e)) {
      return;
    }
    if (!guardPlacementsReadyForAdd()) {
      e.preventDefault();
      clearPaletteDragState();
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    paletteDropHandled = true;
    resetPaletteDragUi();
    closeCatalogPopovers(true);
    clearTapPlacePending();
    let p = canvasPointerFromEvent(e);
    if (!p && typeof e.clientX === "number" && typeof e.clientY === "number") {
      p = clientXYToCanvasPoint(e.clientX, e.clientY);
    }
    if (!p) {
      setStatus("Suelta la pieza sobre la imagen del plano.");
      window.setTimeout(function () {
        paletteDropHandled = false;
      }, 0);
      return;
    }
    placePalettePending(parsed, p.x, p.y);
    setStatus("");
    canvas.requestRenderAll();
    window.setTimeout(function () {
      paletteDropHandled = false;
    }, 0);
  }

  /** Drop en documento y lienzo (sin capa extra que bloquee Fabric). */
  function bindPaletteDropTargets() {
    const root = document.documentElement;
    if (root.dataset && root.dataset.obraPaletteDocDrop === "v14") {
      return;
    }
    if (root.dataset) {
      root.dataset.obraPaletteDocDrop = "v14";
    }
    const dropTargets = [
      document,
      rootEl,
      stageEl,
      canvasWrap,
      canvas.upperCanvasEl,
      canvas.lowerCanvasEl,
    ].filter(Boolean);
    dropTargets.forEach(function (node) {
      node.addEventListener("dragenter", onPaletteDragEnter, true);
      node.addEventListener("dragover", onPaletteDragOver, true);
      node.addEventListener("drop", onPaletteDrop, true);
    });
  }
  bindPaletteDropTargets();
  ensurePaletteChipsDraggable();

  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (draggingFromPalette || pendingPaletteDropPayload) {
      resetPaletteDragUi();
      setStatus("");
      e.preventDefault();
      return;
    }
    if (paletteCanvasDrag) {
      clearPaletteCanvasDrag();
      setStatus("");
      e.preventDefault();
      return;
    }
    if (mousePaletteDrag) {
      clearMousePaletteDrag();
      clearTapPlacePending();
      setStatus("");
      e.preventDefault();
      return;
    }
    if (tapPlacePending) {
      clearTapPlacePending();
      setStatus("");
      e.preventDefault();
      return;
    }
    if (managePanel && managePanel.classList.contains("plan-manage-panel--open")) {
      closeManagePanel();
      e.preventDefault();
      return;
    }
    if (
      isBarrasPopoverOpen() ||
      isEquiposPopoverOpen() ||
      isRepetidoresPopoverOpen() ||
      isInstalacionPopoverOpen() ||
      isRedPopoverOpen() ||
      isCctvPopoverOpen()
    ) {
      closeCatalogPopovers(true);
      e.preventDefault();
    }
  });

  function triggerFilePick() {
    if (floorplanFileInput) floorplanFileInput.click();
  }

  pickFileBtn?.addEventListener("click", triggerFilePick);

  floorplanFileInput?.addEventListener("change", function () {
    if (this.files && this.files[0] && statusEl) {
      setStatus("Archivo: " + this.files[0].name + " — pulsa Enviar imagen para subir.");
    }
  });

  if (cableadoStudio && cfg.cableadoSaveUrl) {
    const saveUrl = String(cfg.cableadoSaveUrl);
    const btnSave = document.getElementById("cableado-btn-save");

    function cableadoSaveBody() {
      const fd = new FormData();
      fd.append(String(cfg.csrfName), String(cfg.csrfHash));
      return fd;
    }

    btnSave?.addEventListener("click", function () {
      flushPlacementsSave();
      btnSave.disabled = true;
      const minWait = PLACEMENT_SAVE_DEBOUNCE_MS + 50;
      const maxWait = 12000;
      const t0 = Date.now();

      function waitIdleThenPost() {
        if (Date.now() - t0 > maxWait) {
          btnSave.disabled = false;
          setStatus("Tiempo de espera: no se pudo confirmar el guardado del plano.");
          return;
        }
        if (placementsSaveInFlight || placementsSaveQueued) {
          window.setTimeout(waitIdleThenPost, 100);
          return;
        }
        fetch(saveUrl, {
          method: "POST",
          body: cableadoSaveBody(),
          credentials: "same-origin",
          headers: { Accept: "application/json" },
        })
          .then(function (r) {
            return r.json().catch(function () {
              return { ok: false };
            });
          })
          .then(function (data) {
            if (data && data.csrfHash) {
              cfg.csrfHash = data.csrfHash;
            }
            setStatus(
              data && data.ok
                ? "Avance de cableado guardado" +
                    (data.progress_percent != null && Number.isFinite(Number(data.progress_percent))
                      ? " · Avance del proyecto: " + String(Math.max(0, Math.min(100, Math.floor(Number(data.progress_percent))))) + " %."
                      : ".")
                : "No se pudo guardar. Reintenta."
            );
          })
          .catch(function () {
            setStatus("Error de red al guardar.");
          })
          .finally(function () {
            btnSave.disabled = false;
          });
      }

      window.setTimeout(waitIdleThenPost, minWait);
    });
  }

  bindPlanCatalogDismiss();
  bindMousePaletteDrag();
  bindAdminCatalogChipHandlers();
  bindCanvasTapPlace();
  ensurePaletteChipsDraggable();
  window.setTimeout(function () {
    bindPaletteTapToPlace();
    bindAdminCatalogClickDelegate();
    ensurePaletteDropLayerElement();
    bindMousePaletteDrag();
    bindAdminCatalogChipHandlers();
    bindCanvasTapPlace();
    ensurePaletteChipsDraggable();
  }, 400);
})();

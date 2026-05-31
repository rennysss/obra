/**
 * Catálogos flotantes del plano (POS, WiFi, CCTV, barras, ductería).
 * Los botones del dock se enlazan directamente (sin click global en document).
 */
(function () {
  "use strict";

  var PALETTE_MAP = {
    "plan-btn-barras-palette": "plan-barras-popover",
    "plan-btn-equipos-palette": "plan-equipos-popover",
    "plan-btn-repetidores-palette": "plan-repetidores-popover",
    "plan-btn-cctv-palette": "plan-cctv-popover",
    "plan-btn-instalacion-palette": "plan-instalacion-popover",
  };

  function qs(id) {
    return document.getElementById(id);
  }

  function shouldKeepCatalogOpen() {
    return !!(
      window.__OBRA_PLAN_INTERACTION &&
      typeof window.__OBRA_PLAN_INTERACTION.shouldKeepCatalogOpen === "function" &&
      window.__OBRA_PLAN_INTERACTION.shouldKeepCatalogOpen()
    );
  }

  function setBtnState(btn, open) {
    if (!btn) return;
    btn.setAttribute("aria-expanded", open ? "true" : "false");
    btn.classList.toggle("is-active", open);
  }

  function closeAllPopovers(force) {
    if (!force && shouldKeepCatalogOpen()) {
      return;
    }
    Object.keys(PALETTE_MAP).forEach(function (btnId) {
      var popId = PALETTE_MAP[btnId];
      var pop = qs(popId);
      var btn = qs(btnId);
      if (pop) pop.hidden = true;
      setBtnState(btn, false);
    });
    var status = qs("plan-status");
    if (status) {
      status.textContent = "";
    }
  }

  function openPopover(btnId, popId) {
    closeAllPopovers(true);
    var pop = qs(popId);
    var btn = qs(btnId);
    if (!pop) return;
    pop.hidden = false;
    pop.removeAttribute("hidden");
    setBtnState(btn, true);
    /* Por si quedó activa la capa de drop del plano (bloqueaba scroll en la lista). */
    if (
      window.__OBRA_PLAN_INTERACTION &&
      typeof window.__OBRA_PLAN_INTERACTION.resetCatalogInteraction === "function"
    ) {
      window.__OBRA_PLAN_INTERACTION.resetCatalogInteraction();
    } else if (
      window.__OBRA_PLAN_INTERACTION &&
      typeof window.__OBRA_PLAN_INTERACTION.hideDropLayer === "function"
    ) {
      window.__OBRA_PLAN_INTERACTION.hideDropLayer();
    }
    var status = qs("plan-status");
    if (status) {
      var root = document.getElementById("plan-view-root");
      var admin = root && root.getAttribute("data-plan-can-edit") === "1";
      status.textContent = admin
        ? "Catálogo abierto: arrastra una pieza al plano y suéltala sobre la imagen, o elígela y haz clic en el plano."
        : "Catálogo abierto: arrastra una pieza al plano y suéltala, o haz clic en el plano.";
    }
  }

  function togglePalette(btnId) {
    var popId = PALETTE_MAP[btnId];
    if (!popId) return;
    var pop = qs(popId);
    var btn = qs(btnId);
    if (!pop || !btn) return;
    if (pop.hidden) {
      openPopover(btnId, popId);
      return;
    }
    if (shouldKeepCatalogOpen()) {
      return;
    }
    pop.hidden = true;
    setBtnState(btn, false);
  }

  function wirePopoverGuards() {
    document.querySelectorAll(".plan-barras-popover").forEach(function (pop) {
      if (pop.dataset.obraPaletteGuard === "1") {
        return;
      }
      pop.dataset.obraPaletteGuard = "1";
      /* No bloquear clics en chips ni controles del catálogo (rompe elegir pieza). */
      pop.addEventListener(
        "click",
        function (ev) {
          if (
            ev.target.closest(
              ".plan-barras-chip, .plan-barras-popover__eye, button, a, input, label, select, textarea"
            )
          ) {
            return;
          }
          ev.stopPropagation();
        },
        true
      );
    });
  }

  function wirePaletteButtons() {
    Object.keys(PALETTE_MAP).forEach(function (btnId) {
      var btn = qs(btnId);
      if (!btn) return;
      if (btn.dataset.obraPaletteBound !== "1") {
        btn.dataset.obraPaletteBound = "1";
        if (!btn.getAttribute("data-obra-palette-toggle")) {
          btn.setAttribute("data-obra-palette-toggle", btnId);
        }
        btn.addEventListener("click", function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          togglePalette(btnId);
        });
      }
    });
    wirePopoverGuards();
  }

  function scheduleWire() {
    wirePaletteButtons();
    window.setTimeout(wirePaletteButtons, 0);
    window.setTimeout(wirePaletteButtons, 400);
    window.setTimeout(wirePaletteButtons, 1200);
  }

  window.obraPlanPaletteToggle = togglePalette;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", scheduleWire);
  } else {
    scheduleWire();
  }
  window.addEventListener("load", scheduleWire);

  window.__OBRA_PLAN_PALETTE_FALLBACK = {
    closeAll: closeAllPopovers,
    toggleButton: togglePalette,
    wire: wirePaletteButtons,
  };
})();

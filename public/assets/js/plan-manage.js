/**
 * Panel «Gestionar plano» (+): independiente de plan.js para que siempre abra.
 */
(function () {
  "use strict";

  function qs(id) {
    return document.getElementById(id);
  }

  function wireManagePanel() {
    var openBtn = qs("plan-btn-open-manage");
    var panel = qs("plan-manage-panel");
    var backdrop = qs("plan-manage-backdrop");
    var closeBtn = qs("plan-manage-close");
    var pickBtn = qs("plan-pick-file");
    var fileInput = qs("floorplan-file");
    var root = qs("plan-view-root");

    if (!openBtn || !panel) {
      return false;
    }

    function openPanel() {
      if (backdrop) {
        backdrop.classList.add("is-open");
        backdrop.setAttribute("aria-hidden", "false");
      }
      panel.classList.add("plan-manage-panel--open");
      panel.setAttribute("aria-hidden", "false");
      openBtn.setAttribute("aria-expanded", "true");
      if (root) {
        root.classList.add("plan-view--manage-open");
      }
      var status = qs("plan-status");
      if (status) {
        status.textContent = "Panel de subida de plano abierto.";
      }
      if (closeBtn) {
        try {
          closeBtn.focus({ preventScroll: true });
        } catch (eFocus) {
          closeBtn.focus();
        }
      }
    }

    function closePanel() {
      if (backdrop) {
        backdrop.classList.remove("is-open");
        backdrop.setAttribute("aria-hidden", "true");
      }
      panel.classList.remove("plan-manage-panel--open");
      panel.setAttribute("aria-hidden", "true");
      openBtn.setAttribute("aria-expanded", "false");
      if (root) {
        root.classList.remove("plan-view--manage-open");
      }
    }

    function onOpenClick(ev) {
      if (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        if (typeof ev.stopImmediatePropagation === "function") {
          ev.stopImmediatePropagation();
        }
      }
      openPanel();
    }

    if (!openBtn.dataset.obraManageBound) {
      openBtn.dataset.obraManageBound = "1";
      openBtn.addEventListener("click", onOpenClick, true);
      openBtn.addEventListener("pointerup", onOpenClick, true);
    }

    if (closeBtn && !closeBtn.dataset.obraManageBound) {
      closeBtn.dataset.obraManageBound = "1";
      closeBtn.addEventListener("click", function (ev) {
        if (ev) ev.preventDefault();
        closePanel();
      });
    }

    if (backdrop && !backdrop.dataset.obraManageBound) {
      backdrop.dataset.obraManageBound = "1";
      backdrop.addEventListener("click", closePanel);
    }

    if (pickBtn && fileInput && !pickBtn.dataset.obraManageBound) {
      pickBtn.dataset.obraManageBound = "1";
      pickBtn.addEventListener("click", function () {
        fileInput.click();
      });
    }

    document.addEventListener(
      "keydown",
      function (ev) {
        if (ev.key === "Escape" && panel.classList.contains("plan-manage-panel--open")) {
          closePanel();
        }
      },
      false
    );

    window.__OBRA_PLAN_MANAGE = { open: openPanel, close: closePanel };
    window.obraOpenManagePanel = onOpenClick;
    return true;
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", wireManagePanel);
  } else {
    wireManagePanel();
  }

  document.addEventListener(
    "click",
    function (ev) {
      var t = ev.target;
      if (!t || !t.closest) {
        return;
      }
      var hit = t.closest("#plan-btn-open-manage");
      if (!hit) {
        return;
      }
      if (window.__OBRA_PLAN_MANAGE && typeof window.__OBRA_PLAN_MANAGE.open === "function") {
        ev.preventDefault();
        ev.stopPropagation();
        window.__OBRA_PLAN_MANAGE.open();
      }
    },
    true
  );
})();

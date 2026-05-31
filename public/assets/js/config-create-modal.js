(function () {
  'use strict';

  var modalEl = document.getElementById('configCreateModal');
  if (!modalEl || typeof bootstrap === 'undefined') {
    return;
  }

  var titleEl = document.getElementById('configCreateModalLabel');
  var bodyEl = document.getElementById('configCreateModalBody');
  function getModal() {
    return bootstrap.Modal.getOrCreateInstance(modalEl);
  }

  /** Actualiza el texto del nombre de archivo elegido (formulario equipo, textos en español). */
  function bindEquipoSvgFileHint(container) {
    if (!container) {
      return;
    }
    var inp = container.querySelector('#equipo_icon_svg_upload');
    var hint = container.querySelector('#equipo_svg_file_hint');
    if (!inp || !hint) {
      return;
    }
    var wrap = container.querySelector('#equipo_svg_preview_wrap');
    var prevImg = container.querySelector('#equipo_svg_preview_img');
    var lastObjUrl = null;
    var empty = hint.getAttribute('data-empty') || 'Ningún archivo seleccionado';
    function sync() {
      hint.textContent =
        inp.files && inp.files.length ? inp.files[0].name : empty;
    }
    function revokePreviewUrl() {
      if (lastObjUrl) {
        try {
          URL.revokeObjectURL(lastObjUrl);
        } catch (e0) {}
        lastObjUrl = null;
      }
    }
    function syncSvgPreview() {
      if (!wrap || !prevImg) {
        return;
      }
      revokePreviewUrl();
      if (inp.files && inp.files.length) {
        var f = inp.files[0];
        var okType = f.type === 'image/svg+xml' || /\.svg$/i.test(f.name || '');
        if (okType) {
          lastObjUrl = URL.createObjectURL(f);
          prevImg.src = lastObjUrl;
          wrap.classList.remove('d-none');
          return;
        }
      }
      var initial = prevImg.getAttribute('data-initial-src') || '';
      if (initial) {
        prevImg.src = initial;
        wrap.classList.remove('d-none');
      } else {
        prevImg.removeAttribute('src');
        wrap.classList.add('d-none');
      }
    }
    inp.addEventListener('change', function () {
      sync();
      syncSvgPreview();
    });
    sync();
    syncSvgPreview();
  }

  /** Actualiza el texto del nombre de archivo elegido (formulario barra). */
  function bindBarraSvgFileHint(container) {
    if (!container) {
      return;
    }
    var inp = container.querySelector('#barra_icon_svg_upload');
    var hint = container.querySelector('#barra_svg_file_hint');
    if (!inp || !hint) {
      return;
    }
    var empty = hint.getAttribute('data-empty') || 'Ningún archivo seleccionado';
    function sync() {
      hint.textContent =
        inp.files && inp.files.length ? inp.files[0].name : empty;
    }
    inp.addEventListener('change', sync);
    sync();
  }

  /** Actualiza el texto del nombre de archivo elegido (material de ductería). */
  function bindDucteriaSvgFileHint(container) {
    if (!container) {
      return;
    }
    var inp = container.querySelector('#ducteria_icon_svg_upload');
    var hint = container.querySelector('#ducteria_svg_file_hint');
    if (!inp || !hint) {
      return;
    }
    var empty = hint.getAttribute('data-empty') || 'Ningún archivo seleccionado';
    function sync() {
      hint.textContent =
        inp.files && inp.files.length ? inp.files[0].name : empty;
    }
    inp.addEventListener('change', sync);
    sync();
  }

  /** Formulario tipo de rack (Configuración → Tipos de rack). */
  function bindRackTypeSvgFileHint(container) {
    if (!container) {
      return;
    }
    var inp = container.querySelector('#rack_icon_svg_upload');
    var hint = container.querySelector('#rack_svg_file_hint');
    if (!inp || !hint) {
      return;
    }
    var empty = hint.getAttribute('data-empty') || 'Ningún archivo seleccionado';
    function sync() {
      hint.textContent =
        inp.files && inp.files.length ? inp.files[0].name : empty;
    }
    inp.addEventListener('change', sync);
    sync();
  }

  /** Enfoca el primer campo del formulario en el cuerpo del modal (Nombre / primer input). */
  function focusFirstField(container) {
    if (!container) {
      return;
    }
    function apply() {
      var el =
        container.querySelector('#config_modal_name') ||
        container.querySelector(
          'input:not([type="hidden"]):not([type="button"]):not([type="submit"]):not([type="reset"]):not([disabled]), select:not([disabled]), textarea:not([disabled])'
        );
      if (!el || typeof el.focus !== 'function') {
        return;
      }
      try {
        el.focus({ preventScroll: true });
      } catch (err) {
        el.focus();
      }
    }
    window.requestAnimationFrame(function () {
      apply();
      window.requestAnimationFrame(apply);
    });
    setTimeout(apply, 0);
    setTimeout(apply, 80);
  }

  /* Si el HTML llega cuando el modal ya terminó de abrirse, Bootstrap ya no vuelve a disparar shown. */
  modalEl.addEventListener('shown.bs.modal', function () {
    focusFirstField(bodyEl);
  });

  modalEl.addEventListener('hidden.bs.modal', function () {
    if (bodyEl) {
      bodyEl.innerHTML = '';
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    bindEquipoSvgFileHint(document);
    bindBarraSvgFileHint(document);
    bindDucteriaSvgFileHint(document);
    bindRackTypeSvgFileHint(document);
  });

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-config-modal-url]');
    if (!trigger) {
      return;
    }
    e.preventDefault();
    var url = trigger.getAttribute('data-config-modal-url');
    if (!url || !bodyEl) {
      return;
    }
    var title = trigger.getAttribute('data-config-modal-title') || 'Nuevo';
    if (titleEl) {
      titleEl.textContent = title;
    }
    bodyEl.innerHTML = '<p class="text-secondary small mb-0">Cargando…</p>';
    getModal().show();

    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {
        'X-Obra-Modal': '1',
        Accept: 'text/html',
      },
    })
      .then(function (res) {
        if (!res.ok) {
          throw new Error('HTTP ' + res.status);
        }
        return res.text();
      })
      .then(function (html) {
        bodyEl.innerHTML = html;
        bindEquipoSvgFileHint(bodyEl);
        bindBarraSvgFileHint(bodyEl);
        bindDucteriaSvgFileHint(bodyEl);
        bindRackTypeSvgFileHint(bodyEl);
        focusFirstField(bodyEl);
      })
      .catch(function () {
        bodyEl.innerHTML =
          '<p class="text-danger small mb-0">No se pudo cargar el formulario. Intenta de nuevo o recarga la página.</p>';
      });
  });

  modalEl.addEventListener('submit', function (e) {
    var form = e.target && e.target.closest ? e.target.closest('form') : null;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('config-modal-create-form')) {
      return;
    }
    if (!modalEl.contains(form)) {
      return;
    }
    e.preventDefault();

    var submitBtn = form.querySelector('[type="submit"]');
    if (submitBtn) {
      submitBtn.disabled = true;
    }

    var fd = new FormData(form);

    fetch(form.action, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: {
        'X-Obra-Modal': '1',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })
      .then(function (res) {
        var ct = res.headers.get('Content-Type') || '';
        if (ct.indexOf('application/json') === -1) {
          throw new Error('not-json');
        }
        return res.json().then(function (data) {
          return { ok: res.ok, status: res.status, data: data };
        });
      })
      .then(function (result) {
        var data = result.data || {};
        if (data.ok === true) {
          getModal().hide();
          window.location.reload();
          return;
        }
        if (result.status === 422 && typeof data.html === 'string') {
          bodyEl.innerHTML = data.html;
          bindEquipoSvgFileHint(bodyEl);
          bindBarraSvgFileHint(bodyEl);
          bindDucteriaSvgFileHint(bodyEl);
          bindRackTypeSvgFileHint(bodyEl);
          focusFirstField(bodyEl);
          return;
        }
        bodyEl.innerHTML =
          '<p class="text-danger small mb-0">No se pudo guardar. Revisa los datos e intenta de nuevo.</p>';
      })
      .catch(function () {
        bodyEl.innerHTML =
          '<p class="text-danger small mb-0">Error de red o del servidor. Intenta de nuevo.</p>';
      })
      .finally(function () {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
      });
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.catalog-modal-delete-btn');
    if (!btn || !(btn instanceof HTMLElement)) {
      return;
    }
    e.preventDefault();
    var url = btn.getAttribute('data-delete-url');
    var name = btn.getAttribute('data-delete-name') || '';
    if (!url) {
      return;
    }
    var msg =
      name !== ''
        ? '¿Eliminar «' + name + '»? Esta acción no se puede deshacer.'
        : '¿Eliminar este registro? Esta acción no se puede deshacer.';
    if (!window.confirm(msg)) {
      return;
    }
    var form = btn.closest('form.config-modal-create-form');
    if (!(form instanceof HTMLFormElement)) {
      return;
    }
    var csrf = form.querySelector('input[type="hidden"][name^="csrf"]');
    var fd = new FormData();
    if (csrf && csrf instanceof HTMLInputElement && csrf.name) {
      fd.append(csrf.name, csrf.value);
    }
    btn.setAttribute('disabled', 'disabled');
    fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: {
        'X-Obra-Modal': '1',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })
      .then(function (res) {
        var ct = res.headers.get('Content-Type') || '';
        if (ct.indexOf('application/json') === -1) {
          throw new Error('not-json');
        }
        return res.json().then(function (data) {
          return { ok: res.ok, status: res.status, data: data };
        });
      })
      .then(function (result) {
        var data = result.data || {};
        if (data.ok === true) {
          if (modalEl && modalEl.contains(btn)) {
            getModal().hide();
          }
          window.location.reload();
          return;
        }
        var m =
          typeof data.message === 'string' && data.message !== ''
            ? data.message
            : 'No se pudo eliminar.';
        window.alert(m);
      })
      .catch(function () {
        window.alert('Error de red o del servidor. Intenta de nuevo.');
      })
      .finally(function () {
        btn.removeAttribute('disabled');
      });
  });
})();

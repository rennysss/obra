<?php
/**
 * Modal único para confirmar eliminación en listados de configuración (catálogos).
 * Incluido una vez en layouts/admin.php. Botones: .catalog-delete-trigger + data-catalog-delete-url + data-catalog-delete-name.
 */
?>
<div class="modal fade" id="catalogDeleteModal" tabindex="-1" aria-labelledby="catalogDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-secondary shadow-lg" data-bs-theme="dark" style="background-color: #2e3033; color: #ececf1;">
            <form id="catalogDeleteForm" method="post" action="#">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary">
                    <h2 class="modal-title h5 mb-0" id="catalogDeleteModalLabel">Eliminar</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="catalogDeleteMessage"></p>
                </div>
                <div class="modal-footer border-secondary d-flex justify-content-between align-items-center gap-2">
                    <button type="submit" class="btn text-danger bg-transparent border-0 p-2 catalog-delete-confirm-icon" aria-label="Eliminar" title="Eliminar">
                        <i class="bi bi-trash fs-4" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
  if (window.__obraCatalogDeleteModalInit) {
    return;
  }
  window.__obraCatalogDeleteModalInit = true;

  var modalEl = document.getElementById('catalogDeleteModal');
  var formEl = document.getElementById('catalogDeleteForm');
  var msgEl = document.getElementById('catalogDeleteMessage');
  if (!modalEl || !formEl || !msgEl || typeof bootstrap === 'undefined') {
    return;
  }
  var modal = bootstrap.Modal.getOrCreateInstance(modalEl);

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.catalog-delete-trigger');
    if (!btn) {
      return;
    }
    e.preventDefault();
    var url = btn.getAttribute('data-catalog-delete-url');
    var name = btn.getAttribute('data-catalog-delete-name') || '';
    if (!url) {
      return;
    }
    formEl.setAttribute('action', url);
    msgEl.textContent =
      '¿Eliminar «' + name + '»? Esta acción no se puede deshacer.';
    modal.show();
  });
})();
</script>

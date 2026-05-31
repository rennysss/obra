<?php
$user     = $user ?? [];
$username = trim((string) ($user['username'] ?? ''));
if ($username === '') {
    $username = (string) ($user['email'] ?? '');
}
$avatarPath = trim((string) ($user['avatar'] ?? ''));
$avatarUrl  = $avatarPath !== '' ? upload_url($avatarPath) : '';
?>
<?= $this->extend($layout ?? 'layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card shadow-sm border-secondary bg-dark text-light mx-auto position-relative overflow-hidden" style="max-width: 520px;">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-3 mb-4">
            <?php if ($avatarUrl !== '') : ?>
                <img src="<?= esc($avatarUrl) ?>" alt="" class="rounded-circle border border-secondary flex-shrink-0" width="56" height="56" style="object-fit: cover;">
            <?php else : ?>
                <span class="rounded-circle border border-secondary flex-shrink-0 bg-black d-inline-block" style="width:56px;height:56px;min-width:56px;" role="img" aria-label="Sin foto de perfil"></span>
            <?php endif; ?>
            <h1 class="h4 mb-0">Perfil</h1>
        </div>

        <form id="perfil-form" method="post" action="<?= site_url('perfil') ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="perfil_usuario" class="form-label">Usuario</label>
                <input type="text" class="form-control" id="perfil_usuario" value="<?= esc($username) ?>" disabled readonly autocomplete="username">
            </div>

            <div class="mb-3">
                <label for="perfil_name" class="form-label">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="name" id="perfil_name" class="form-control" required maxlength="120"
                       value="<?= esc(old('name', (string) ($user['name'] ?? ''))) ?>" autocomplete="name">
            </div>

            <div class="mb-3">
                <label for="perfil_password" class="form-label">Contraseña</label>
                <input type="password" name="password" id="perfil_password" class="form-control" minlength="8" maxlength="191" autocomplete="new-password"
                       placeholder="Dejar en blanco para no cambiar">
                <p class="form-text small text-secondary mb-0">Mínimo 8 caracteres si deseas cambiarla.</p>
            </div>

            <div class="mb-3">
                <label for="perfil_email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" id="perfil_email" class="form-control" required maxlength="191"
                       value="<?= esc(old('email', (string) ($user['email'] ?? ''))) ?>" autocomplete="email">
            </div>

            <div class="mb-4">
                <span class="form-label d-block" id="perfil_avatar_label">Imagen</span>
                <div class="perfil-file-picker mb-2">
                    <input type="file" name="avatar" id="perfil_avatar" class="visually-hidden" accept="image/jpeg,image/png,image/webp" aria-labelledby="perfil_avatar_label" aria-describedby="perfil_avatar_help">
                    <label for="perfil_avatar" class="btn btn-sm btn-outline-secondary mb-0">Elegir archivo</label>
                    <span class="perfil-file-picker__name" id="perfil_avatar_display" aria-live="polite">Ningún archivo seleccionado</span>
                </div>
                <p class="form-text small text-secondary mb-0" id="perfil_avatar_help">JPG, PNG o WebP. Máximo 2 MB.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="perfil-submit">Guardar</button>
            </div>
        </form>
    </div>
    <div id="perfil-save-overlay" class="perfil-save-overlay d-none" aria-hidden="true">
        <div class="spinner-border text-light mb-3" role="status" style="width: 2.5rem; height: 2.5rem;">
            <span class="visually-hidden">Cargando</span>
        </div>
        <p class="mb-0 small text-light px-2" id="perfil-save-overlay-msg"></p>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var input = document.getElementById('perfil_avatar');
  var display = document.getElementById('perfil_avatar_display');
  if (input && display) {
    var empty = 'Ningún archivo seleccionado';
    input.addEventListener('change', function () {
      display.textContent = (input.files && input.files[0]) ? input.files[0].name : empty;
    });
  }

  var form = document.getElementById('perfil-form');
  var overlay = document.getElementById('perfil-save-overlay');
  var msgEl = document.getElementById('perfil-save-overlay-msg');
  var submitBtn = document.getElementById('perfil-submit');
  if (!form || !overlay) return;

  form.addEventListener('submit', function () {
    if (!form.checkValidity()) {
      return;
    }
    var hasFile = input && input.files && input.files.length > 0;
    if (msgEl) {
      msgEl.textContent = hasFile
        ? 'Subiendo imagen, puede tardar unos segundos. No cierres esta ventana…'
        : 'Guardando perfil…';
    }
    overlay.classList.remove('d-none');
    overlay.setAttribute('aria-hidden', 'false');
    if (submitBtn) submitBtn.disabled = true;
  });
})();
</script>
<?= $this->endSection() ?>

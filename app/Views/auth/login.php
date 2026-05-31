<?= $this->extend($layout ?? 'layouts/auth') ?>

<?= $this->section('content') ?>
<div class="card shadow-lg border-0">
    <div class="card-body p-4 p-md-5">
        <form method="post" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="email" class="form-label">Correo</label>
                <input type="email" name="email" id="email" class="form-control" value="<?= esc(old('email', '')) ?>" required autocomplete="username">
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" name="password" id="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary shadow-sm fw-semibold py-2">Entrar</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

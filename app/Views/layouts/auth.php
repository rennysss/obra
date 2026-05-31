<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Acceso') ?> — Obra</title>
    <?= $this->include('partials/head_assets') ?>
</head>
<body class="auth-page min-vh-100 d-flex flex-column align-items-center justify-content-center px-3 py-5">
<div class="auth-page__bg" aria-hidden="true"></div>
<div class="position-relative w-100" style="max-width: 420px;">
    <div class="text-center mb-4">
        <?php
        $logoPng = FCPATH . 'assets/img/logo.png';
        $logoSvg = FCPATH . 'assets/img/logo.svg';
        if (is_file($logoPng)) {
            $logoUrl = base_url('assets/img/logo.png');
        } elseif (is_file($logoSvg)) {
            $logoUrl = base_url('assets/img/logo.svg');
        } else {
            $logoUrl = null;
        }
        ?>
        <?php if ($logoUrl !== null) : ?>
            <img src="<?= esc($logoUrl) ?>" alt="Logo" class="img-fluid mb-2" style="max-height: 130px; width: auto; height: auto;" loading="eager">
        <?php else : ?>
            <div class="rounded-3 border border-secondary border-opacity-50 text-secondary-emphasis d-inline-block px-4 py-3 small mb-2 bg-dark bg-opacity-25">
                Coloca tu logo en <code class="text-light">public/assets/img/logo.png</code>
            </div>
        <?php endif; ?>
    </div>
    <div class="auth-card-wrap">
        <?= $this->include('partials/flash') ?>
        <?= $this->renderSection('content') ?>
    </div>
</div>
<?= $this->include('partials/scripts_bootstrap') ?>
</body>
</html>

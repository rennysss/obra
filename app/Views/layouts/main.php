<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Obra') ?> — Seguimiento</title>
    <?= $this->include('partials/head_assets') ?>
    <?= $this->renderSection('styles') ?>
</head>
<body class="bg-light min-vh-100 d-flex flex-column">
<nav class="navbar navbar-expand-md navbar-light bg-white border-bottom shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="<?= site_url('dashboard') ?>">Obra</a>
        <?php if (! empty($auth)) : ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= site_url('dashboard') ?>">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <span class="navbar-text small text-muted"><?= esc($auth['name'] ?? '') ?> <span class="badge bg-secondary"><?= esc($auth['role'] ?? '') ?></span></span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light border btn-sm" href="<?= site_url('logout') ?>">Salir</a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container flex-grow-1 py-3">
    <?= $this->include('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>
<?= $this->include('partials/scripts_bootstrap') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>

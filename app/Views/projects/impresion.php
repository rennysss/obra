<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <h1 class="h3 mb-0">Impresión</h1>
</div>
<p class="text-muted mb-4"><?= esc($project['name'] ?? '') ?> · PDF en <strong>A4 horizontal</strong>: portada y planos por sector (red, Wi-Fi y CCTV) con iconos sin nombres.</p>
<div class="d-flex justify-content-start mt-4 pt-3 border-top border-secondary-subtle">
    <a class="btn btn-primary" href="<?= site_url('projects/' . (int) $project['id'] . '/impresion/pdf') ?>">Descargar PDF</a>
</div>
<?= $this->endSection() ?>

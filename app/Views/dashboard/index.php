<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<p class="text-muted small mb-3">Hola, <strong><?= esc($auth['name'] ?? '') ?></strong>.</p>

<?php if (! empty($instalador_sin_proyectos)) : ?>
    <div class="alert alert-warning border-0 shadow-sm" role="alert">
        No tienes proyectos asignados. Pide al administrador que te agregue en <strong>Colaboradores</strong> del proyecto.
    </div>
<?php endif; ?>

<?= $this->include('partials/dashboard_charts') ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<?= $this->include('partials/dashboard_charts_script') ?>
<?= $this->endSection() ?>

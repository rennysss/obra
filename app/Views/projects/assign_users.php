<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="card">
    <h1><?= esc($title) ?></h1>
    <p class="muted">Colaboradores e instaladores asignados pueden trabajar en ductería y cableado. Los instaladores tienen permisos limitados en el plano (solicitud de cambios de posición).</p>
    <form method="post" action="<?= site_url('projects/' . $project['id'] . '/colaboradores') ?>">
        <?= csrf_field() ?>
        <?php foreach ($colabUsers as $u) : ?>
            <div class="form-row">
                <label>
                    <input type="checkbox" name="user_ids[]" value="<?= (int) $u['id'] ?>"
                        <?= in_array((int) $u['id'], $assigned, true) ? 'checked' : '' ?>>
                    <?= esc($u['name']) ?> — <?= esc($u['email']) ?>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($colabUsers === []) : ?>
            <p class="muted">No hay usuarios con rol colaborador o instalador. Crea uno en la base de datos.</p>
        <?php endif; ?>
        <div class="form-actions mt-3">
            <button type="submit" class="btn btn-light border shadow-sm">Guardar</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('projects/' . $project['id']) ?>">Volver</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

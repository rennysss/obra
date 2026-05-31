<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="toolbar">
    <h1 style="margin:0;"><?= esc($title) ?></h1>
    <div class="ms-auto d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('projects/' . $project['id']) ?>">Volver</a>
    </div>
</div>

<div class="card">
    <h2>Nuevo trazo</h2>
    <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado') ?>">
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="kind">Tipo</label>
            <select name="kind" id="kind" required>
                <option value="ducteria">Ductería</option>
                <option value="cableado">Cableado</option>
            </select>
        </div>
        <div class="form-row">
            <label for="name">Nombre / tramo</label>
            <input type="text" name="name" id="name" value="<?= esc(old('name', '')) ?>" required>
        </div>
        <div class="form-row">
            <label for="color_hex">Color</label>
            <input type="color" name="color_hex" id="color_hex" value="#3B82F6">
        </div>
        <div class="form-row">
            <label for="progress_percent">Avance %</label>
            <input type="number" name="progress_percent" id="progress_percent" min="0" max="100" value="0">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-light border shadow-sm">Registrar</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Registros y avance</h2>
    <?php if ($runs === []) : ?>
        <p class="muted">No hay trazos aún.</p>
    <?php else : ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Nombre</th>
                    <th>Color</th>
                    <th>Avance</th>
                    <th>Actualizar</th>
                    <?php if (($auth['role'] ?? '') === 'admin') : ?>
                        <th>Eliminar</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($runs as $r) : ?>
                    <tr>
                        <td><?= esc($r['kind']) ?></td>
                        <td><?= esc($r['name']) ?></td>
                        <td><span style="display:inline-block;width:1rem;height:1rem;border-radius:2px;background:<?= esc($r['color_hex']) ?>;vertical-align:middle;"></span></td>
                        <td><?= (int) $r['progress_percent'] ?>%</td>
                        <td>
                            <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado/' . $r['id']) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="number" name="progress_percent" min="0" max="100" value="<?= (int) $r['progress_percent'] ?>" style="width:4rem;">
                                <input type="color" name="color_hex" value="<?= esc($r['color_hex']) ?>" style="width:3rem;padding:0;">
                                <button type="submit" class="btn btn-sm btn-light border">Guardar</button>
                            </form>
                        </td>
                        <?php if (($auth['role'] ?? '') === 'admin') : ?>
                            <td>
                                <form method="post" action="<?= site_url('projects/' . $project['id'] . '/ducteria-cableado/delete/' . $r['id']) ?>" onsubmit="return confirm('¿Eliminar este trazo?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="card shadow-sm w-100">
    <div class="card-body p-4">
        <h1 class="h4 mb-4">Nuevo proyecto</h1>

        <form method="post" action="<?= site_url('projects/new') ?>" novalidate>
            <?= csrf_field() ?>
            <?php
            $architects    = $architects ?? [];
            $site_managers = $site_managers ?? [];
            $mx_states      = $mx_states ?? [];
            $marcas        = $marcas ?? [];
            $oldArch        = (string) old('architect_id', '');
            $oldMgr         = (string) old('site_manager_id', '');
            $oldStateId     = (string) old('state_id', '');
            $oldMarcaId     = (string) old('marca_id', '');
            ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="marca_id" class="form-label">Marca <span class="text-danger">*</span></label>
                    <select name="marca_id" id="marca_id" class="form-select w-100" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($marcas as $mk) : ?>
                            <?php $mid = (int) ($mk['id'] ?? 0); ?>
                            <option value="<?= $mid ?>"<?= $oldMarcaId !== '' && (int) $oldMarcaId === $mid ? ' selected' : '' ?>><?= esc((string) ($mk['name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="city" class="form-label">Ciudad del proyecto <span class="text-danger">*</span></label>
                    <input type="text" name="city" id="city" class="form-control w-100" value="<?= esc(old('city', '')) ?>" required maxlength="120" autocomplete="address-level2">
                </div>
                <div class="col-md-6">
                    <label for="state_id" class="form-label">Estado (entidad federativa) <span class="text-danger">*</span></label>
                    <select name="state_id" id="state_id" class="form-select w-100" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($mx_states as $st) : ?>
                            <?php $sid = (int) ($st['id'] ?? 0); ?>
                            <option value="<?= $sid ?>"<?= $oldStateId !== '' && (int) $oldStateId === $sid ? ' selected' : '' ?>><?= esc((string) ($st['name'] ?? '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="architect_id" class="form-label">Arquitecto encargado <span class="text-danger">*</span></label>
                    <select name="architect_id" id="architect_id" class="form-select w-100" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($architects as $a) : ?>
                            <option value="<?= (int) $a['id'] ?>"<?= $oldArch !== '' && (int) $oldArch === (int) $a['id'] ? ' selected' : '' ?>><?= esc($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="site_manager_id" class="form-label">Responsable de la obra <span class="text-danger">*</span></label>
                    <select name="site_manager_id" id="site_manager_id" class="form-select w-100" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach ($site_managers as $m) : ?>
                            <option value="<?= (int) $m['id'] ?>"<?= $oldMgr !== '' && (int) $oldMgr === (int) $m['id'] ? ' selected' : '' ?>><?= esc($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="start_date" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" id="start_date" class="form-control w-100" value="<?= esc(old('start_date', '')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="end_date" class="form-label">Fecha de entrega <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" id="end_date" class="form-control w-100" value="<?= esc(old('end_date', '')) ?>" required>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Descripción</label>
                    <textarea name="description" id="description" class="form-control w-100" rows="3" maxlength="5000"><?= esc(old('description', '')) ?></textarea>
                </div>
                <div class="col-12">
                    <?php $canSubmit = $architects !== [] && $site_managers !== [] && $mx_states !== [] && $marcas !== []; ?>
                    <?php if ($mx_states === []) : ?>
                        <p class="text-danger small mb-0">Falta el catálogo de entidades federativas. Ejecuta en la base el script <code>sql/2026-05-07-mx-estados.sql</code>.</p>
                    <?php endif; ?>
                    <?php if ($marcas === []) : ?>
                        <p class="text-danger small mb-0">No hay marcas. Crea al menos una en <a href="<?= site_url('admin/configuracion/marcas') ?>">Configuración → Marcas</a>.</p>
                    <?php endif; ?>
                    <div class="form-actions pt-1">
                        <button type="submit" class="btn btn-primary"<?= $canSubmit ? '' : ' disabled' ?>>Guardar proyecto</button>
                        <a class="btn btn-outline-secondary" href="<?= site_url('projects') ?>">Cancelar</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

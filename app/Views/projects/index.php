<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <h1 class="h3 mb-0">Proyectos</h1>
    <?php if (($auth['role'] ?? '') === 'admin') : ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-sm btn-outline-secondary text-secondary btn-obra-config-plus"
               href="<?= site_url('projects/new') ?>"
               title="Nuevo proyecto">
                <i class="bi bi-plus-lg" aria-hidden="true"></i><span class="visually-hidden">Nuevo proyecto</span>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (($auth['role'] ?? '') === 'visor') : ?>
    <?php
    /** @var list<array{state: string, cities: list<array{city: string, projects: list<array<string, mixed>>}>}> $projects_grouped */
    $projects_grouped = is_array($projects_grouped ?? null) ? $projects_grouped : [];
    $vfState          = (string) ($visor_state_filter ?? '');
    $vfCity           = (string) ($visor_city_filter ?? '');
    ?>
    <?php if ($projects_grouped === []) : ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted mb-0">No hay proyectos registrados.</p>
            </div>
        </div>
    <?php else : ?>
        <?php if ($vfState !== '' || $vfCity !== '') : ?>
            <p class="small text-muted mb-3">
                <?php if ($vfCity !== '') : ?>
                    Mostrando: <strong><?= esc($vfCity) ?></strong><?php if ($vfState !== '') : ?>, <?= esc($vfState) ?><?php endif; ?>.
                <?php else : ?>
                    Mostrando estado: <strong><?= esc($vfState) ?></strong>.
                <?php endif; ?>
                <a href="<?= site_url('projects') ?>">Ver todos</a>
            </p>
        <?php endif; ?>
        <div class="accordion shadow-sm" id="visorProyectosAccordion">
            <?php foreach ($projects_grouped as $gi => $block) : ?>
                <?php
                $stName = (string) ($block['state'] ?? '');
                $accId  = 'visor-acc-' . (string) $gi;
                $stateMatch = $vfState === '' || strcasecmp($stName, $vfState) === 0;
                $showState  = $vfState === '' || $stateMatch;
                ?>
                <?php if (! $showState) : ?>
                    <?php continue; ?>
                <?php endif; ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading-<?= esc($accId, 'attr') ?>">
                        <button class="accordion-button<?= ($vfState !== '' && strcasecmp($stName, $vfState) === 0) || ($vfState === '' && $gi === 0) ? '' : ' collapsed' ?>"
                                type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?= esc($accId, 'attr') ?>"
                                aria-expanded="<?= ($vfState !== '' && strcasecmp($stName, $vfState) === 0) || ($vfState === '' && $gi === 0) ? 'true' : 'false' ?>"
                                aria-controls="collapse-<?= esc($accId, 'attr') ?>">
                            <?= esc($stName) ?>
                        </button>
                    </h2>
                    <div id="collapse-<?= esc($accId, 'attr') ?>" class="accordion-collapse collapse<?= ($vfState !== '' && strcasecmp($stName, $vfState) === 0) || ($vfState === '' && $gi === 0) ? ' show' : '' ?>"
                         aria-labelledby="heading-<?= esc($accId, 'attr') ?>">
                        <div class="accordion-body">
                            <?php foreach ($block['cities'] ?? [] as $cityBlock) : ?>
                                <?php
                                $cityName = (string) ($cityBlock['city'] ?? '');
                                $plist    = is_array($cityBlock['projects'] ?? null) ? $cityBlock['projects'] : [];
                                $cityMatch = $vfCity === '' || strcasecmp($cityName, $vfCity) === 0;
                                ?>
                                <?php if (! $cityMatch) : ?>
                                    <?php continue; ?>
                                <?php endif; ?>
                                <h3 class="h6 text-secondary border-bottom pb-2 mb-2"><?= esc($cityName) ?></h3>
                                <?php if ($plist === []) : ?>
                                    <p class="small text-muted">Sin proyectos en esta ciudad.</p>
                                <?php else : ?>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-sm table-striped align-middle mb-0">
                                            <thead>
                                            <tr>
                                                <th>Marca</th>
                                                <th class="d-none d-md-table-cell">Estado del proyecto</th>
                                                <th class="text-center d-none d-sm-table-cell" style="width:5rem;">Avance</th>
                                                <th class="d-none d-lg-table-cell">Entrega</th>
                                                <th></th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php foreach ($plist as $p) : ?>
                                                <?php
                                                $end  = $p['end_date'] ?? null;
                                                $endS = ($end !== null && $end !== '') ? date('d/m/Y', strtotime((string) $end)) : '—';
                                                $stKey = (string) ($p['status'] ?? \App\Models\ProjectModel::STATUS_EJECUCION);
                                                $stLab = \App\Models\ProjectModel::STATUS_LABELS[$stKey] ?? $stKey;
                                                $pct   = max(0, min(100, (int) ($p['progress_percent'] ?? 0)));
                                                ?>
                                                <tr>
                                                    <td><?= esc($p['name'] ?? '') ?></td>
                                                    <td class="d-none d-md-table-cell"><span class="badge rounded-pill text-bg-light border small"><?= esc($stLab) ?></span></td>
                                                    <td class="text-center d-none d-sm-table-cell small fw-semibold"><?= $pct ?>%</td>
                                                    <td class="d-none d-lg-table-cell small"><?= esc($endS) ?></td>
                                                    <td><a class="btn btn-sm btn-light border" href="<?= site_url('projects/' . (int) ($p['id'] ?? 0)) ?>">Abrir</a></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php elseif ($projects === []) : ?>
    <div class="card">
        <p>No hay proyectos asignados. Un administrador debe crear un proyecto y asignarte acceso.</p>
    </div>
<?php else : ?>
    <div class="card shadow-sm overflow-hidden">
        <div class="table-responsive">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead>
            <tr>
                <th>Marca</th>
                <th class="d-none d-md-table-cell">Ubicación</th>
                <th class="d-none d-md-table-cell">Estado</th>
                <th class="text-center d-none d-sm-table-cell" style="width:5rem;">Avance</th>
                <th class="d-none d-lg-table-cell">Entrega</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($projects as $p) : ?>
                <?php
                $city  = trim((string) ($p['city'] ?? ''));
                $state = trim((string) ($p['state'] ?? ''));
                $loc   = $city !== '' || $state !== '' ? trim($city . ($city !== '' && $state !== '' ? ', ' : '') . $state) : '—';
                $end   = $p['end_date'] ?? null;
                $endS  = ($end !== null && $end !== '') ? date('d/m/Y', strtotime((string) $end)) : '—';
                $stKey = (string) ($p['status'] ?? \App\Models\ProjectModel::STATUS_EJECUCION);
                $stLab = \App\Models\ProjectModel::STATUS_LABELS[$stKey] ?? $stKey;
                $pct   = max(0, min(100, (int) ($p['progress_percent'] ?? 0)));
                ?>
                <tr>
                    <td><?= esc($p['name']) ?></td>
                    <td class="d-none d-md-table-cell text-muted small"><?= esc($loc) ?></td>
                    <td class="d-none d-md-table-cell"><span class="badge rounded-pill text-bg-light border small"><?= esc($stLab) ?></span></td>
                    <td class="text-center d-none d-sm-table-cell small fw-semibold"><?= $pct ?>%</td>
                    <td class="d-none d-lg-table-cell small"><?= esc($endS) ?></td>
                    <td><a class="btn btn-sm btn-light border" href="<?= site_url('projects/' . $p['id']) ?>">Abrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

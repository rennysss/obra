<?php

use App\Models\ProjectModel;

/** @var list<array<string, mixed>> $internetContractTypesCatalog */
$internetContractTypesCatalog = is_array($internetContractTypesCatalog ?? null) ? $internetContractTypesCatalog : [];
/** @var list<array<string, mixed>> $rackTypesCatalog */
$rackTypesCatalog = is_array($rackTypesCatalog ?? null) ? $rackTypesCatalog : [];
/** @var list<array<string, mixed>> $mxStates */
$mxStates = is_array($mxStates ?? null) ? $mxStates : [];
/** @var list<array<string, mixed>> $architects */
$architects = is_array($architects ?? null) ? $architects : [];
/** @var list<array<string, mixed>> $site_managers */
$site_managers = is_array($site_managers ?? null) ? $site_managers : [];

$ymdInput = static function ($d): string {
    if ($d === null || $d === '') {
        return '';
    }
    $t = strtotime((string) $d);

    return $t !== false ? date('Y-m-d', $t) : '';
};
?>
<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/project-resumen-mobile.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<section class="project-resumen-charts d-md-none mb-3" aria-label="Indicadores de cartera">
    <div class="project-resumen-charts__head">
        <h2 class="h6 mb-0">Indicadores</h2>
        <?php if (in_array($auth['role'] ?? '', ['admin', 'visor'], true)) : ?>
            <a class="btn btn-link btn-sm p-0 project-resumen-charts__dash-link" href="<?= site_url('dashboard') ?>">Dashboard completo</a>
        <?php endif; ?>
    </div>
    <?= $this->include('partials/dashboard_charts', ['chart_id_suffix' => 'Resumen', 'chart_compact' => true]) ?>
</section>

<div class="card shadow-sm mb-3 project-resumen-detail">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= esc($project['name']) ?></h1>

        <?php if (($auth['role'] ?? '') === 'admin') : ?>
            <?php
            $pid        = (int) ($project['id'] ?? 0);
            $defStateId = (string) (int) ($projectStateId ?? 0);
            $defArch    = (string) (int) ($project['architect_id'] ?? 0);
            $defMgr     = (string) (int) ($project['site_manager_id'] ?? 0);
            $sdVal = $ymdInput($project['start_date'] ?? null);
            $edVal = $ymdInput($project['end_date'] ?? null);
            ?>
            <form method="post" action="<?= site_url('projects/' . $pid . '/detalles') ?>" class="mb-0">
                <?= csrf_field() ?>
                <div class="profile-dl profile-dl--form mb-0" style="grid-template-columns: minmax(10rem, 14rem) 1fr; align-items: center;">
                    <label for="proj_city" class="form-label mb-0 profile-dl--form-label">Ciudad</label>
                    <div>
                        <input type="text" name="city" id="proj_city" class="form-control form-control-sm" required maxlength="120" autocomplete="address-level2"
                               value="<?= esc(old('city', (string) ($project['city'] ?? ''))) ?>">
                    </div>
                    <label for="proj_state_id" class="form-label mb-0 profile-dl--form-label">Estado</label>
                    <div>
                        <select name="state_id" id="proj_state_id" class="form-select form-select-sm" required>
                            <option value="">— Seleccionar —</option>
                            <?php foreach ($mxStates as $st) : ?>
                                <?php $sid = (int) ($st['id'] ?? 0); ?>
                                <option value="<?= $sid ?>"<?= (string) old('state_id', $defStateId) === (string) $sid ? ' selected' : '' ?>><?= esc((string) ($st['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="proj_architect_id" class="form-label mb-0 profile-dl--form-label">Arquitecto encargado</label>
                    <div>
                        <select name="architect_id" id="proj_architect_id" class="form-select form-select-sm" required>
                            <option value="">— Seleccionar —</option>
                            <?php foreach ($architects as $a) : ?>
                                <?php $aid = (int) ($a['id'] ?? 0); ?>
                                <option value="<?= $aid ?>"<?= (string) old('architect_id', $defArch) === (string) $aid ? ' selected' : '' ?>><?= esc((string) ($a['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="proj_site_manager_id" class="form-label mb-0 profile-dl--form-label">Responsable de la obra</label>
                    <div>
                        <select name="site_manager_id" id="proj_site_manager_id" class="form-select form-select-sm" required>
                            <option value="">— Seleccionar —</option>
                            <?php foreach ($site_managers as $m) : ?>
                                <?php $mid = (int) ($m['id'] ?? 0); ?>
                                <option value="<?= $mid ?>"<?= (string) old('site_manager_id', $defMgr) === (string) $mid ? ' selected' : '' ?>><?= esc((string) ($m['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="proj_start_date" class="form-label mb-0 profile-dl--form-label">Fecha de inicio</label>
                    <div>
                        <input type="date" name="start_date" id="proj_start_date" class="form-control form-control-sm" required value="<?= esc(old('start_date', $sdVal)) ?>">
                    </div>
                    <label for="proj_end_date" class="form-label mb-0 profile-dl--form-label">Fecha de entrega</label>
                    <div>
                        <input type="date" name="end_date" id="proj_end_date" class="form-control form-control-sm" required value="<?= esc(old('end_date', $edVal)) ?>">
                    </div>
                    <label for="proj_description" class="form-label mb-0 profile-dl--form-label">Descripción</label>
                    <div>
                        <textarea name="description" id="proj_description" class="form-control form-control-sm" rows="3" maxlength="5000"><?= esc(old('description', (string) ($project['description'] ?? ''))) ?></textarea>
                    </div>
                    <span class="profile-dl--form-label" aria-hidden="true"></span>
                    <div class="pt-2">
                        <button type="submit" class="btn btn-primary btn-sm">Actualizar</button>
                    </div>
                </div>
            </form>
        <?php else : ?>
            <dl class="profile-dl mb-0" style="grid-template-columns: minmax(10rem, 14rem) 1fr;">
                <dt>Ciudad</dt>
                <dd><?= esc($project['city'] ?? '') !== '' ? esc($project['city']) : '—' ?></dd>
                <dt>Estado</dt>
                <dd><?= esc($project['state'] ?? '') !== '' ? esc($project['state']) : '—' ?></dd>
                <dt>Arquitecto encargado</dt>
                <dd><?= esc($project['architect_name'] ?? '') !== '' ? esc($project['architect_name']) : '—' ?></dd>
                <dt>Responsable de la obra</dt>
                <dd><?= esc($project['site_manager_name'] ?? '') !== '' ? esc($project['site_manager_name']) : '—' ?></dd>
                <dt>Fecha de inicio</dt>
                <dd><?php
                    $sd = $project['start_date'] ?? null;
                    echo ($sd !== null && $sd !== '') ? esc(date('d/m/Y', strtotime((string) $sd))) : '—';
                ?></dd>
                <dt>Fecha de entrega</dt>
                <dd><?php
                    $ed = $project['end_date'] ?? null;
                    echo ($ed !== null && $ed !== '') ? esc(date('d/m/Y', strtotime((string) $ed))) : '—';
                ?></dd>
                <?php if (! empty($project['description'])) : ?>
                    <dt>Descripción</dt>
                    <dd class="text-break"><?= nl2br(esc($project['description'])) ?></dd>
                <?php endif; ?>
            </dl>
        <?php endif; ?>
    </div>
</div>

<?php if (($auth['role'] ?? '') === 'admin') : ?>
    <?php
    $oldRack = old('rack_type_id');
    $curRack = $oldRack !== null && $oldRack !== '' ? (string) (int) $oldRack : (string) (int) ($project['rack_type_id'] ?? 0);
    if ($curRack === '0') {
        $curRack = '';
    }
    $oldEn = old('energia_regulada');
    $curEn = $oldEn !== null && $oldEn !== '' ? (string) (int) $oldEn : (string) (int) ($project['energia_regulada'] ?? 0);
    if ($curEn === '0') {
        $curEn = '';
    }
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h2 class="visually-hidden">Rack / Energía regulada</h2>
            <form method="post" action="<?= site_url('projects/' . (int) $project['id'] . '/avance') ?>" class="mb-0">
                <?= csrf_field() ?>
                <div class="profile-dl profile-dl--form mb-0" style="grid-template-columns: minmax(10rem, 14rem) 1fr; align-items: center;">
                    <label for="rack_type_id" class="form-label mb-0 profile-dl--form-label">Rack</label>
                    <div>
                        <select name="rack_type_id" id="rack_type_id" class="form-select form-select-sm">
                            <option value="">— Sin seleccionar —</option>
                            <?php foreach ($rackTypesCatalog as $rt) : ?>
                                <?php $tid = (int) ($rt['id'] ?? 0); ?>
                                <option value="<?= $tid ?>"<?= $curRack !== '' && (int) $curRack === $tid ? ' selected' : '' ?>><?= esc($rt['name'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="energia_regulada" class="form-label mb-0 profile-dl--form-label">Energía regulada</label>
                    <div>
                        <select name="energia_regulada" id="energia_regulada" class="form-select form-select-sm">
                            <option value="">— Sin seleccionar —</option>
                            <?php foreach (ProjectModel::ENERGIA_REGULADA_LABELS as $ev => $elab) : ?>
                                <option value="<?= (int) $ev ?>"<?= $curEn !== '' && (int) $curEn === (int) $ev ? ' selected' : '' ?>><?= esc($elab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <span class="profile-dl--form-label" aria-hidden="true"></span>
                    <div class="pt-2">
                        <button type="submit" class="btn btn-primary btn-sm">Actualizar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php
    $oldInternetTipoId = old('internet_contract_type_id');
    $curInternetTipoId = $oldInternetTipoId !== null && $oldInternetTipoId !== ''
        ? (string) (int) $oldInternetTipoId
        : (string) (int) ($project['internet_contract_type_id'] ?? 0);
    if ($curInternetTipoId === '0') {
        $curInternetTipoId = '';
    }
    $internetFechaVal = $ymdInput(old('internet_fecha_corte', $project['internet_fecha_corte'] ?? null));
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-3">Internet</h2>
            <form method="post" action="<?= site_url('projects/' . (int) $project['id'] . '/internet') ?>" class="mb-0" autocomplete="off">
                <?= csrf_field() ?>
                <div class="profile-dl profile-dl--form mb-0" style="grid-template-columns: minmax(10rem, 14rem) 1fr; align-items: center;">
                    <label for="internet_contrato" class="form-label mb-0 profile-dl--form-label">Contrato</label>
                    <div>
                        <input type="text" name="internet_contrato" id="internet_contrato" class="form-control form-control-sm" maxlength="255"
                               value="<?= esc(old('internet_contrato', (string) ($project['internet_contrato'] ?? ''))) ?>">
                    </div>
                    <label for="internet_contract_type_id" class="form-label mb-0 profile-dl--form-label">Tipo de contrato</label>
                    <div>
                        <select name="internet_contract_type_id" id="internet_contract_type_id" class="form-select form-select-sm">
                            <option value="">— Sin seleccionar —</option>
                            <?php foreach ($internetContractTypesCatalog as $ict) : ?>
                                <?php
                                $ictId   = (int) ($ict['id'] ?? 0);
                                $ictName = (string) ($ict['name'] ?? '');
                                $ictInactive = (int) ($ict['active'] ?? 1) !== 1;
                                ?>
                                <?php if ($ictId > 0) : ?>
                                    <option
                                        value="<?= $ictId ?>"
                                        <?= $curInternetTipoId !== '' && (int) $curInternetTipoId === $ictId ? ' selected' : '' ?>
                                    ><?= esc($ictName) ?><?= $ictInactive ? ' (inactivo)' : '' ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="internet_fecha_corte" class="form-label mb-0 profile-dl--form-label">Fecha de corte</label>
                    <div>
                        <input type="date" name="internet_fecha_corte" id="internet_fecha_corte" class="form-control form-control-sm" value="<?= esc($internetFechaVal) ?>">
                    </div>
                    <label for="internet_ssid" class="form-label mb-0 profile-dl--form-label">SSID</label>
                    <div>
                        <input type="text" name="internet_ssid" id="internet_ssid" class="form-control form-control-sm" maxlength="128" spellcheck="false"
                               value="<?= esc(old('internet_ssid', (string) ($project['internet_ssid'] ?? ''))) ?>">
                    </div>
                    <label for="internet_clave" class="form-label mb-0 profile-dl--form-label">Clave</label>
                    <div>
                        <input type="password" name="internet_clave" id="internet_clave" class="form-control form-control-sm" maxlength="255" autocomplete="new-password"
                               value=""
                               placeholder="<?= ! empty($project['internet_clave']) ? '•••••••• (escribe solo si cambias la clave)' : '' ?>">
                        <?php if (! empty($project['internet_clave'])) : ?>
                            <p class="small text-muted mb-0 mt-1">Hay una clave guardada. Déjalo vacío para conservarla.</p>
                        <?php endif; ?>
                    </div>
                    <label for="internet_ip" class="form-label mb-0 profile-dl--form-label">IP</label>
                    <div>
                        <input type="text" name="internet_ip" id="internet_ip" class="form-control form-control-sm" maxlength="45" spellcheck="false"
                               value="<?= esc(old('internet_ip', (string) ($project['internet_ip'] ?? ''))) ?>"
                               placeholder="ej. 192.168.1.10">
                    </div>
                    <label for="internet_submascara" class="form-label mb-0 profile-dl--form-label">Submáscara de red</label>
                    <div>
                        <input type="text" name="internet_submascara" id="internet_submascara" class="form-control form-control-sm" maxlength="45" spellcheck="false"
                               value="<?= esc(old('internet_submascara', (string) ($project['internet_submascara'] ?? ''))) ?>"
                               placeholder="ej. 255.255.255.0">
                    </div>
                    <label for="internet_gateway" class="form-label mb-0 profile-dl--form-label">Gateway</label>
                    <div>
                        <input type="text" name="internet_gateway" id="internet_gateway" class="form-control form-control-sm" maxlength="45" spellcheck="false"
                               value="<?= esc(old('internet_gateway', (string) ($project['internet_gateway'] ?? ''))) ?>"
                               placeholder="ej. 192.168.1.1">
                    </div>
                    <span class="profile-dl--form-label" aria-hidden="true"></span>
                    <div class="pt-2">
                        <button type="submit" class="btn btn-primary btn-sm">Actualizar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if (($auth['role'] ?? '') !== 'admin') : ?>
    <?php
    $tipoReadable = trim((string) ($internetContractTypeName ?? ''));
    $fc = $project['internet_fecha_corte'] ?? null;
    $fcFmt = ($fc !== null && $fc !== '') ? esc(date('d/m/Y', strtotime((string) $fc))) : '—';
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-3">Internet</h2>
            <dl class="profile-dl mb-0" style="grid-template-columns: minmax(10rem, 14rem) 1fr;">
                <dt>Contrato</dt>
                <dd><?= esc((string) ($project['internet_contrato'] ?? '')) !== '' ? esc($project['internet_contrato']) : '—' ?></dd>
                <dt>Tipo de contrato</dt>
                <dd><?= $tipoReadable !== '' ? esc($tipoReadable) : '—' ?></dd>
                <dt>Fecha de corte</dt>
                <dd><?= $fcFmt ?></dd>
                <dt>SSID</dt>
                <dd><?= esc((string) ($project['internet_ssid'] ?? '')) !== '' ? esc($project['internet_ssid']) : '—' ?></dd>
                <dt>Clave</dt>
                <dd><?= ! empty($project['internet_clave']) ? '••••••••' : '—' ?></dd>
                <dt>IP</dt>
                <dd><?= esc((string) ($project['internet_ip'] ?? '')) !== '' ? esc($project['internet_ip']) : '—' ?></dd>
                <dt>Submáscara de red</dt>
                <dd><?= esc((string) ($project['internet_submascara'] ?? '')) !== '' ? esc($project['internet_submascara']) : '—' ?></dd>
                <dt>Gateway</dt>
                <dd><?= esc((string) ($project['internet_gateway'] ?? '')) !== '' ? esc($project['internet_gateway']) : '—' ?></dd>
            </dl>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<?= $this->include('partials/dashboard_charts_script', [
    'chart_id_suffix'         => 'Resumen',
    'chart_init_mobile_only'  => true,
]) ?>
<?= $this->endSection() ?>

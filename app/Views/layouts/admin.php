<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Panel') ?> — Obra</title>
    <?= $this->include('partials/head_assets') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-sidebar.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<?php
$logoPng = FCPATH . 'assets/img/logo.png';
$logoSvg = FCPATH . 'assets/img/logo.svg';
if (is_file($logoPng)) {
    $headerLogoUrl = base_url('assets/img/logo.png');
} elseif (is_file($logoSvg)) {
    $headerLogoUrl = base_url('assets/img/logo.svg');
} else {
    $headerLogoUrl = null;
}
$pid = (int) ($admin_selected_project_id ?? 0);
$projectsList = $admin_projects ?? [];
/** Título del `<select>` (ciudad visible también en la opción seleccionada). */
$adminProyectoSelectTitle = 'Proyecto';
if ($pid > 0 && $projectsList !== []) {
    foreach ($projectsList as $_sp) {
        if ((int) ($_sp['id'] ?? 0) !== $pid) {
            continue;
        }
        $_n = trim((string) ($_sp['name'] ?? ''));
        $_c = trim((string) ($_sp['city'] ?? ''));
        $_s = trim((string) ($_sp['state'] ?? ''));
        $_loc = ($_c !== '' || $_s !== '')
            ? trim($_c . ($_c !== '' && $_s !== '' ? ', ' : '') . $_s)
            : '';
        $adminProyectoSelectTitle = $_loc !== '' ? ($_n !== '' ? $_n . ' — ' . $_loc : $_loc) : ($_n !== '' ? $_n : 'Proyecto');
        break;
    }
}
$u            = uri_string();
$pp           = $pid > 0 ? 'projects/' . $pid : '';
$uNorm        = rtrim((string) $u, '/');
/** Ruta activa de Configuración (solo admin; el JS del sidebar siempre necesita esta variable). */
$cfgActive    = (($auth['role'] ?? '') === 'admin') && str_starts_with($u, 'admin/configuracion');
/** Plano / Ductería: el aside ya sale colapsado para evitar un frame expandido y el “brinco” al hidratar con JS. */
$adminCanvasLayout = $pp !== '' && ($uNorm === $pp . '/plano' || $uNorm === $pp . '/barras' || $uNorm === $pp . '/inventario' || $uNorm === $pp . '/ducteria-cableado' || $uNorm === $pp . '/cableado' || $uNorm === $pp . '/rack');
/** Enlace a catálogo de configuración: limpia el proyecto elegido en sesión y abre la ruta indicada. */
$adminConfigNav = static function (string $segment): string {
    $segment = trim($segment, '/');
    $full    = $segment === '' ? 'admin/configuracion' : 'admin/configuracion/' . $segment;

    return site_url('admin/quitar-proyecto?next=' . rawurlencode($full));
};
$authName     = trim((string) ($auth['name'] ?? 'Usuario'));
$authRole     = (string) ($auth['role'] ?? '');
$shellIsInstalador = ! empty($shell_is_instalador);
$roleLabel    = match ($authRole) {
    'admin'       => 'Administrador',
    'instalador'  => 'Instalador',
    'colaborador' => 'Colaborador',
    'visor'       => 'Visor',
    default       => $authRole !== '' ? ucfirst($authRole) : 'Usuario',
};
$parts        = preg_split('/\s+/', $authName) ?: [];
$initials     = '';
foreach (array_slice($parts, 0, 2) as $w) {
    $initials .= strtoupper(substr((string) $w, 0, 1));
}
$initials = $initials !== '' ? $initials : '?';
$headerNotifCount = 0;
$__notifUid = (int) ($auth['id'] ?? 0);
if ($__notifUid > 0 && ($authRole === 'admin' || $shellIsInstalador)) {
    $headerNotifCount = model(\App\Models\NotificationModel::class)->countUnread($__notifUid);
}
$headerAvatarRel  = trim((string) ($auth['avatar'] ?? ''));
$headerAvatarUrl  = $headerAvatarRel !== '' ? upload_url($headerAvatarRel) : '';
?>
<body class="bg-light min-vh-100 d-flex flex-column admin-app<?= $adminCanvasLayout ? ' admin-app--canvas-layout' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm sticky-top flex-shrink-0">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2 mb-0" href="<?= site_url('dashboard') ?>">
            <?php if ($headerLogoUrl !== null) : ?>
                <img src="<?= esc($headerLogoUrl) ?>" alt="" height="37" class="d-inline-block" loading="lazy">
            <?php else : ?>
                <span class="fw-bold text-primary">Obra</span>
            <?php endif; ?>
        </a>
        <div class="ms-auto d-flex align-items-center admin-navbar-actions">
            <div class="dropdown">
                <button type="button" class="btn btn-link p-2 position-relative text-decoration-none admin-navbar-bell dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" id="adminNotifBell" aria-label="Notificaciones" title="Notificaciones">
                    <i class="bi bi-bell fs-5" aria-hidden="true"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill admin-navbar-bell-badge<?= $headerNotifCount > 0 ? '' : ' d-none' ?>" id="adminNotifBadge"><?= $headerNotifCount > 99 ? '99+' : (int) $headerNotifCount ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-0 admin-notif-menu" id="adminNotifMenu" aria-labelledby="adminNotifBell" style="min-width: 22rem; max-width: 26rem;">
                    <li class="dropdown-header py-2 border-bottom">Notificaciones</li>
                    <li class="px-0">
                        <ul class="admin-notif-list list-unstyled mb-0" id="adminNotifList"
                            data-notif-url="<?= esc(site_url('notifications/json'), 'attr') ?>"
                            data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
                            data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>"
                            data-is-admin="<?= ($authRole === 'admin') ? '1' : '0' ?>"
                            data-request-approve-url="<?= esc(site_url('projects/0/plano/solicitudes-cambio/0/aprobar'), 'attr') ?>"
                            data-request-reject-url="<?= esc(site_url('projects/0/plano/solicitudes-cambio/0/rechazar'), 'attr') ?>">
                            <li class="px-3 py-3 text-muted small">Cargando…</li>
                        </ul>
                    </li>
                </ul>
            </div>
            <div class="dropdown">
                <button class="btn admin-navbar-user-toggle d-flex align-items-center gap-2 text-start" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="adminNavbarUserMenu" aria-label="Menú de usuario">
                    <?php if ($headerAvatarUrl !== '') : ?>
                        <img src="<?= esc($headerAvatarUrl) ?>" alt="" class="admin-navbar-user-photo admin-navbar-user-photo--img flex-shrink-0" width="36" height="36" loading="lazy">
                    <?php else : ?>
                        <span class="admin-navbar-user-photo flex-shrink-0" aria-hidden="true"><?= esc($initials) ?></span>
                    <?php endif; ?>
                    <span class="admin-navbar-user-name d-none d-sm-inline">
                        <?= esc($authName) ?>
                        <span class="admin-navbar-user-role small text-muted">(<?= esc($roleLabel) ?>)</span>
                    </span>
                    <i class="bi bi-chevron-down small flex-shrink-0" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" aria-labelledby="adminNavbarUserMenu">
                    <li><a class="dropdown-item" href="<?= site_url('perfil') ?>">Perfil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= site_url('logout') ?>">Salir</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="admin-shell flex-grow-1">
    <aside id="adminSidebar" class="admin-sidebar<?= $adminCanvasLayout ? ' admin-sidebar--collapsed' : '' ?><?= $shellIsInstalador ? ' admin-sidebar--instalador' : '' ?>" aria-label="Menú principal">
        <a class="admin-sidebar__profile" href="<?= site_url('perfil') ?>" title="Perfil">
            <?php if ($headerAvatarUrl !== '') : ?>
                <img src="<?= esc($headerAvatarUrl) ?>" alt="" class="admin-sidebar__avatar-img flex-shrink-0" width="40" height="40" loading="lazy">
            <?php else : ?>
                <span class="admin-sidebar__avatar" aria-hidden="true"><?= esc($initials) ?></span>
            <?php endif; ?>
            <span class="admin-sidebar__profile-text">
                <span class="admin-sidebar__profile-name"><?= esc($authName) ?></span>
                <span class="admin-sidebar__profile-role d-block"><?= esc($roleLabel) ?></span>
            </span>
            <i class="bi bi-chevron-right admin-sidebar__profile-chevron" aria-hidden="true"></i>
        </a>
        <?php if ($shellIsInstalador) : ?>
        <div class="admin-sidebar__project-picker">
            <label class="form-label small text-uppercase mb-1 d-block" for="admin-proyecto">
                <span class="admin-sidebar__label-full">Proyecto</span>
            </label>
            <select id="admin-proyecto" class="form-select" title="<?= esc($adminProyectoSelectTitle) ?>">
                <option value="">— Elegir proyecto —</option>
                <?php foreach ($projectsList as $p) : ?>
                    <?php
                    $_pc = trim((string) ($p['city'] ?? ''));
                    $_ps = trim((string) ($p['state'] ?? ''));
                    $_ploc = ($_pc !== '' || $_ps !== '')
                        ? trim($_pc . ($_pc !== '' && $_ps !== '' ? ', ' : '') . $_ps)
                        : '';
                    $_pname = (string) ($p['name'] ?? '');
                    $_optLabel = $_ploc !== '' ? $_pname . ' — ' . $_ploc : $_pname;
                    $_optTitle = $_ploc !== '' ? $_pname . ' — ' . $_ploc : $_pname;
                    ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $pid === (int) $p['id'] ? 'selected' : '' ?> title="<?= esc($_optTitle) ?>"><?= esc($_optLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($pid > 0) : ?>
        <nav class="admin-sidebar__icon-rail" aria-label="Accesos del proyecto">
            <a class="admin-sidebar__link<?= ($u === $pp) ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid) ?>" title="Resumen">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Resumen</span>
            </a>
            <a class="admin-sidebar__link<?= ($u === $pp . '/plano') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/plano') ?>" title="Plano">
                <i class="bi bi-image" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Plano</span>
            </a>
            <a class="admin-sidebar__link<?= ($u === $pp . '/barras') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/barras') ?>" title="Barras">
                <i class="bi bi-columns-gap" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Barras</span>
            </a>
            <a class="admin-sidebar__link<?= str_contains($u, $pp . '/ducteria-cableado') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/ducteria-cableado') ?>" title="Ductería">
                <i class="bi bi-diagram-3" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Ductería</span>
            </a>
            <a class="admin-sidebar__link<?= str_contains($u, $pp . '/cableado') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/cableado') ?>" title="Cableado">
                <i class="bi bi-ethernet" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Cableado</span>
            </a>
            <a class="admin-sidebar__link<?= str_starts_with($u, $pp . '/rack') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/rack') ?>" title="Rack">
                <i class="bi bi-hdd-rack" aria-hidden="true"></i>
                <span class="admin-sidebar__text">Rack</span>
            </a>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
        <div class="admin-sidebar__body">
            <?php if (! $shellIsInstalador) : ?>
            <div class="admin-sidebar__project">
                <label class="form-label small text-uppercase mb-1 d-block" for="admin-proyecto">
                    <span class="admin-sidebar__label-full">Proyecto</span>
                </label>
                <select id="admin-proyecto" class="form-select" title="<?= esc($adminProyectoSelectTitle) ?>">
                    <option value="">— Elegir proyecto —</option>
                    <?php foreach ($projectsList as $p) : ?>
                        <?php
                        $_pc = trim((string) ($p['city'] ?? ''));
                        $_ps = trim((string) ($p['state'] ?? ''));
                        $_ploc = ($_pc !== '' || $_ps !== '')
                            ? trim($_pc . ($_pc !== '' && $_ps !== '' ? ', ' : '') . $_ps)
                            : '';
                        $_pname = (string) ($p['name'] ?? '');
                        /* Ciudad y estado van en el texto del `<option>` (también se ve al cerrado el select). */
                        $_optLabel = $_ploc !== '' ? $_pname . ' — ' . $_ploc : $_pname;
                        $_optTitle = $_ploc !== '' ? $_pname . ' — ' . $_ploc : $_pname;
                        ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $pid === (int) $p['id'] ? 'selected' : '' ?> title="<?= esc($_optTitle) ?>"><?= esc($_optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($pid > 0) : ?>
                    <nav class="admin-sidebar__project-modules admin-sidebar__group-panel mt-2 pt-2" aria-label="Accesos del proyecto">
                        <ul class="admin-sidebar__tree list-unstyled mb-0" role="list">
                            <li>
                                <a class="admin-sidebar__sublink<?= ($u === $pp) ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid) ?>" title="Resumen">
                                    <i class="bi bi-info-circle admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Resumen</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= ($u === $pp . '/plano') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/plano') ?>" title="Plano">
                                    <i class="bi bi-image admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Plano</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= ($u === $pp . '/barras') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/barras') ?>" title="Barras">
                                    <i class="bi bi-columns-gap admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Barras</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= str_contains($u, $pp . '/ducteria-cableado') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/ducteria-cableado') ?>" title="Ductería">
                                    <i class="bi bi-diagram-3 admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Ductería</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= str_contains($u, $pp . '/cableado') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/cableado') ?>" title="Cableado">
                                    <i class="bi bi-ethernet admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Cableado</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= str_starts_with($u, $pp . '/rack') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/rack') ?>" title="Rack">
                                    <i class="bi bi-hdd-rack admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Rack</span>
                                </a>
                            </li>
                            <?php if (! $shellIsInstalador) : ?>
                            <li>
                                <a class="admin-sidebar__sublink<?= ($u === $pp . '/inventario') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/inventario') ?>" title="Inventario">
                                    <i class="bi bi-clipboard-check admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Inventario</span>
                                </a>
                            </li>
                            <li>
                                <a class="admin-sidebar__sublink<?= str_contains($u, $pp . '/impresion') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $pid . '/impresion') ?>" title="Impresión">
                                    <i class="bi bi-printer admin-sidebar__sub-ico" aria-hidden="true"></i>
                                    <span class="admin-sidebar__text">Impresión</span>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if (! $shellIsInstalador) : ?>
            <div class="admin-sidebar__nav-head">Navegación</div>
            <nav class="d-flex flex-column" aria-label="Principal">
                <a class="admin-sidebar__link<?= ($u === 'dashboard' || $u === '') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('dashboard') ?>" title="Dashboard">
                    <i class="bi bi-speedometer2" aria-hidden="true"></i>
                    <span class="admin-sidebar__text">Dashboard</span>
                </a>
                <a class="admin-sidebar__link<?= ($u === 'projects') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('projects') ?>" title="Lista de proyectos">
                    <i class="bi bi-kanban" aria-hidden="true"></i>
                    <span class="admin-sidebar__text">Lista de proyectos</span>
                </a>
            </nav>
            <?php endif; ?>
            <?php if (($auth['role'] ?? '') === 'admin') : ?>
            <div class="admin-sidebar__group<?= $cfgActive ? '' : ' admin-sidebar__group--collapsed' ?>" data-sidebar-group="config">
                <button type="button" class="admin-sidebar__group-toggle<?= $cfgActive ? ' admin-sidebar__group-toggle--active' : '' ?>" id="adminSidebarCfgToggle" aria-expanded="<?= $cfgActive ? 'true' : 'false' ?>" aria-controls="adminSidebarCfgPanel">
                    <i class="bi bi-gear" aria-hidden="true"></i>
                    <span class="admin-sidebar__text">Configuración</span>
                    <i class="bi bi-chevron-down admin-sidebar__group-chevron" aria-hidden="true"></i>
                </button>
                <div class="admin-sidebar__subwrap admin-sidebar__group-panel" id="adminSidebarCfgPanel" role="region" aria-label="Configuración">
                <ul class="admin-sidebar__tree list-unstyled mb-0" role="list">
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/arquitectos') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('arquitectos') ?>" title="Arquitectos">
                            <i class="bi bi-person-badge admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Arquitectos</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/responsables') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('responsables') ?>" title="Responsables">
                            <i class="bi bi-person-lines-fill admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Responsables</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/ambientes') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('ambientes') ?>" title="Ambientes">
                            <i class="bi bi-box-seam admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Ambientes</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/barras') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('barras') ?>" title="Barras">
                            <i class="bi bi-columns-gap admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Barras</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/equipos') && ! str_starts_with($u, 'admin/configuracion/equipos-wifi') && ! str_starts_with($u, 'admin/configuracion/equipos-instalacion') && ! str_starts_with($u, 'admin/configuracion/equipos-cctv') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('equipos') ?>" title="Equipos POS">
                            <i class="bi bi-hdd-stack admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Equipos POS</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/equipos-wifi') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('equipos-wifi') ?>" title="Equipos WiFi">
                            <i class="bi bi-wifi admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Equipos WiFi</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/equipos-cctv') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('equipos-cctv') ?>" title="Equipos CCTV">
                            <i class="bi bi-camera-video admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Equipos CCTV</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/equipos-instalacion') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('equipos-instalacion') ?>" title="Equipos de red">
                            <i class="bi bi-ethernet admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Equipos de red</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= ($u === 'admin/configuracion/rack' || str_starts_with($u, 'admin/configuracion/rack/')) ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('rack') ?>" title="Tipos de rack">
                            <i class="bi bi-hdd-network admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Tipos de rack</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/tipos-ducteria') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('tipos-ducteria') ?>" title="Material de ductería">
                            <i class="bi bi-diagram-3 admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Material de ductería</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/marcas') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('marcas') ?>" title="Marcas">
                            <i class="bi bi-tag admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Marcas</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/tipos-proyecto') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('tipos-proyecto') ?>" title="Tipos de proyectos">
                            <i class="bi bi-folder2 admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Tipos de proyectos</span>
                        </a>
                    </li>
                    <li>
                        <a class="admin-sidebar__sublink<?= str_starts_with($u, 'admin/configuracion/tipos-contrato-internet') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= $adminConfigNav('tipos-contrato-internet') ?>" title="Tipos de contrato de internet">
                            <i class="bi bi-receipt admin-sidebar__sub-ico" aria-hidden="true"></i>
                            <span class="admin-sidebar__text">Tipos de contratos de internet</span>
                        </a>
                    </li>
                </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="admin-sidebar__footer">
            <button type="button" id="adminSidebarToggle" class="admin-sidebar__toggle" aria-expanded="<?= $adminCanvasLayout ? 'false' : 'true' ?>" aria-controls="adminSidebar" title="<?= $adminCanvasLayout ? 'Expandir menú' : 'Contraer menú' ?>">
                <i class="bi <?= $adminCanvasLayout ? 'bi-chevron-right' : 'bi-chevron-left' ?> admin-sidebar__toggle-icon" aria-hidden="true"></i>
                <span class="visually-hidden admin-sidebar__toggle-label"><?= $adminCanvasLayout ? 'Expandir menú lateral' : 'Contraer menú lateral' ?></span>
            </button>
        </div>
    </aside>

    <main id="adminMain" class="admin-main overflow-auto">
        <div class="container-fluid py-3 py-lg-4">
            <?= $this->include('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<script>
(function () {
  var el = document.getElementById('admin-proyecto');
  if (el) {
    var base = <?= json_encode(rtrim(site_url('admin/seleccionar-proyecto'), '/')) ?>;
    var clearProject = <?= json_encode(site_url('admin/quitar-proyecto')) ?>;
    el.addEventListener('change', function () {
      if (!this.value) {
        location.href = clearProject;
        return;
      }
      location.href = base + '/' + this.value;
    });
  }

  var KEY = 'obra.adminSidebarCollapsed';
  var aside = document.getElementById('adminSidebar');
  var btn = document.getElementById('adminSidebarToggle');
  if (!aside) return;

  function isCanvasModulePath(pathname) {
    var p = String(pathname || '').split('?')[0].replace(/\/+$/, '');
    return /(^|\/)projects\/\d+\/(plano|barras|inventario|ducteria-cableado|cableado|rack)$/.test(p);
  }

  function setIcon(collapsed) {
    if (!btn) return;
    var icon = btn.querySelector('.admin-sidebar__toggle-icon');
    if (!icon) return;
    icon.className = 'bi admin-sidebar__toggle-icon ' + (collapsed ? 'bi-chevron-right' : 'bi-chevron-left');
  }

  function apply(collapsed) {
    var cur = aside.classList.contains('admin-sidebar--collapsed');
    if (cur === collapsed) {
      return;
    }
    aside.classList.toggle('admin-sidebar--collapsed', collapsed);
    if (btn) {
      btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      btn.title = collapsed ? 'Expandir menú' : 'Contraer menú';
      setIcon(collapsed);
      var vh = btn.querySelector('.admin-sidebar__toggle-label');
      if (vh) {
        vh.textContent = collapsed ? 'Expandir menú lateral' : 'Contraer menú lateral';
      }
    }
    try {
      localStorage.setItem(KEY, collapsed ? '1' : '0');
    } catch (e) {}
  }

  var stored = null;
  try {
    stored = localStorage.getItem(KEY);
  } catch (e) {}
  var pathNorm = location.pathname.split('?')[0].replace(/\/+$/, '');
  var onCanvas =
    (document.body && document.body.classList.contains('admin-app--canvas-layout')) ||
    isCanvasModulePath(pathNorm);
  if (onCanvas) {
    if (!aside.classList.contains('admin-sidebar--collapsed')) {
      apply(true);
    } else {
      try {
        if (stored !== '1') {
          localStorage.setItem(KEY, '1');
        }
      } catch (eCanvas) {}
    }
  } else {
    apply(stored === '1');
  }

  if (btn) {
    btn.addEventListener('click', function () {
      apply(!aside.classList.contains('admin-sidebar--collapsed'));
    });
  }

  /* Plano / Ductería: colapsar el lateral antes de cargar para dar todo el ancho al lienzo (transición CSS ~220ms). */
  document.addEventListener(
    'click',
    function (ev) {
      var a = ev.target.closest ? ev.target.closest('a[href]') : null;
      if (!a) return;
      if (ev.defaultPrevented) return;
      if (typeof ev.button === 'number' && ev.button !== 0) return;
      if (ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return;
      var hrefAttr = a.getAttribute('href');
      if (!hrefAttr || hrefAttr.charAt(0) === '#') return;
      var url;
      try {
        url = new URL(a.href, location.href);
      } catch (eNav) {
        return;
      }
      if (url.origin !== location.origin) return;
      if (!isCanvasModulePath(url.pathname)) return;
      var here = location.pathname.split('?')[0].replace(/\/+$/, '');
      var there = url.pathname.replace(/\/+$/, '');
      if (there === here && String(url.search || '') === String(location.search || '')) {
        ev.preventDefault();
        if (!aside.classList.contains('admin-sidebar--collapsed')) {
          apply(true);
        }
        return;
      }
      ev.preventDefault();
      var dest = a.href;
      var alreadyCollapsed = aside.classList.contains('admin-sidebar--collapsed');
      if (!alreadyCollapsed) {
        apply(true);
      }
      if (alreadyCollapsed) {
        window.location.href = dest;
      } else {
        window.setTimeout(function () {
          window.location.href = dest;
        }, 240);
      }
    },
    true
  );

  /* Configuración: chevron contrae el submenú */
  var GKEY = 'obra.sidebarGroups';
  function readGroups() {
    try {
      var raw = localStorage.getItem(GKEY);
      return raw ? JSON.parse(raw) : {};
    } catch (e) {
      return {};
    }
  }
  function writeGroups(o) {
    try {
      localStorage.setItem(GKEY, JSON.stringify(o));
    } catch (e) {}
  }
  function applyGroup(groupEl, expanded) {
    var btn = groupEl.querySelector('.admin-sidebar__group-toggle');
    var panel = groupEl.querySelector('.admin-sidebar__group-panel');
    if (!btn || !panel) return;
    btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    groupEl.classList.toggle('admin-sidebar__group--collapsed', !expanded);
  }
  var cfgRouteActive = <?= $cfgActive ? 'true' : 'false' ?>;
  document.querySelectorAll('.admin-sidebar__group').forEach(function (groupEl) {
    var id = groupEl.getAttribute('data-sidebar-group');
    if (!id) return;
    var btn = groupEl.querySelector('.admin-sidebar__group-toggle');
    var panel = groupEl.querySelector('.admin-sidebar__group-panel');
    if (!btn || !panel) return;
    var st = readGroups();
    if (id === 'config' && !cfgRouteActive) {
      applyGroup(groupEl, false);
      st.config = false;
      writeGroups(st);
    } else if (Object.prototype.hasOwnProperty.call(st, id)) {
      applyGroup(groupEl, !!st[id]);
    }
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      applyGroup(groupEl, open);
      var o = readGroups();
      o[id] = open;
      writeGroups(o);
    });
  });
})();
</script>
<?= $this->include('partials/config_create_modal') ?>
<?= $this->include('partials/scripts_bootstrap') ?>
<?php if ($authRole === 'admin' || $shellIsInstalador) :
    $__notifJs = FCPATH . 'assets/js/admin-notifications.js';
    $__notifVer = is_file($__notifJs) ? (string) filemtime($__notifJs) : (string) time();
    ?>
<script src="<?= base_url('assets/js/admin-notifications.js?v=' . $__notifVer) ?>"></script>
<?php endif; ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>

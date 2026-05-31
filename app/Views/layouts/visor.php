<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Obra') ?> — Seguimiento</title>
    <?= $this->include('partials/head_assets') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-sidebar.css') ?>">
    <?= $this->renderSection('styles') ?>
</head>
<?php
/** @var list<array<string, mixed>> $visor_projects_select */
$visor_projects_select = is_array($visor_projects_select ?? null) ? $visor_projects_select : [];

$logoPng = FCPATH . 'assets/img/logo.png';
$logoSvg = FCPATH . 'assets/img/logo.svg';
if (is_file($logoPng)) {
    $headerLogoUrl = base_url('assets/img/logo.png');
} elseif (is_file($logoSvg)) {
    $headerLogoUrl = base_url('assets/img/logo.svg');
} else {
    $headerLogoUrl = null;
}

$u = uri_string();

$visorSelectedProjectId = 0;
if (preg_match('#^projects/(\d+)#', $u, $m)) {
    $visorSelectedProjectId = (int) $m[1];
}

$visorProyectoSelectTitle = 'Proyecto';
if ($visorSelectedProjectId > 0 && $visor_projects_select !== []) {
    foreach ($visor_projects_select as $_sp) {
        if ((int) ($_sp['id'] ?? 0) !== $visorSelectedProjectId) {
            continue;
        }
        $_n = trim((string) ($_sp['name'] ?? ''));
        $_c = trim((string) ($_sp['city'] ?? ''));
        $_s = trim((string) ($_sp['state'] ?? ''));
        $_loc = ($_c !== '' || $_s !== '')
            ? trim($_c . ($_c !== '' && $_s !== '' ? ', ' : '') . $_s)
            : '';
        $visorProyectoSelectTitle = $_loc !== '' ? ($_n !== '' ? $_n . ' — ' . $_loc : $_loc) : ($_n !== '' ? $_n : 'Proyecto');
        break;
    }
}

$authName  = trim((string) ($auth['name'] ?? 'Usuario'));
$parts     = preg_split('/\s+/', $authName) ?: [];
$initials  = '';
foreach (array_slice($parts, 0, 2) as $w) {
    $initials .= strtoupper(substr((string) $w, 0, 1));
}
$initials = $initials !== '' ? $initials : '?';
$headerAvatarRel = trim((string) ($auth['avatar'] ?? ''));
$headerAvatarUrl = $headerAvatarRel !== '' ? upload_url($headerAvatarRel) : '';
$headerNotifCount = (int) (session()->get('header_notification_count') ?? 0);

$vid = $visorSelectedProjectId;
$vpp = $vid > 0 ? 'projects/' . $vid : '';
$uNorm = rtrim((string) $u, '/');
$visorCanvasLayout = $vid > 0 && (
    $uNorm === $vpp . '/barras'
    || $uNorm === $vpp . '/plano'
    || $uNorm === $vpp . '/inventario'
    || str_contains($u, $vpp . '/ducteria-cableado')
    || str_contains($u, $vpp . '/cableado')
    || str_starts_with($u, $vpp . '/rack')
);
?>
<body class="bg-light min-vh-100 d-flex flex-column admin-app visor-app<?= $visorCanvasLayout ? ' admin-app--canvas-layout' : '' ?>">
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
            <button type="button" class="btn btn-link p-2 position-relative text-decoration-none admin-navbar-bell" aria-label="Notificaciones" title="Notificaciones">
                <i class="bi bi-bell fs-5" aria-hidden="true"></i>
                <?php if ($headerNotifCount > 0) : ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill admin-navbar-bell-badge"><?= $headerNotifCount > 99 ? '99+' : (int) $headerNotifCount ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown">
                <button class="btn admin-navbar-user-toggle d-flex align-items-center gap-2 text-start" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="visorNavbarUserMenu" aria-label="Menú de usuario">
                    <?php if ($headerAvatarUrl !== '') : ?>
                        <img src="<?= esc($headerAvatarUrl) ?>" alt="" class="admin-navbar-user-photo admin-navbar-user-photo--img flex-shrink-0" width="36" height="36" loading="lazy">
                    <?php else : ?>
                        <span class="admin-navbar-user-photo flex-shrink-0" aria-hidden="true"><?= esc($initials) ?></span>
                    <?php endif; ?>
                    <span class="admin-navbar-user-name d-none d-sm-inline"><?= esc($authName) ?></span>
                    <i class="bi bi-chevron-down small flex-shrink-0" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" aria-labelledby="visorNavbarUserMenu">
                    <li><a class="dropdown-item" href="<?= site_url('perfil') ?>">Perfil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= site_url('logout') ?>">Salir</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="admin-shell flex-grow-1">
    <aside id="visorSidebar" class="admin-sidebar<?= $visorCanvasLayout ? ' admin-sidebar--collapsed' : '' ?>" aria-label="Menú visor">
        <div class="admin-sidebar__body">
            <div class="admin-sidebar__nav-head">Menú</div>
            <nav class="d-flex flex-column" aria-label="Principal">
                <a class="admin-sidebar__link<?= ($u === 'dashboard' || $u === '') ? ' admin-sidebar__link--active' : '' ?>" href="<?= site_url('dashboard') ?>" title="Dashboard">
                    <i class="bi bi-speedometer2" aria-hidden="true"></i>
                    <span class="admin-sidebar__text">Dashboard</span>
                </a>
            </nav>

            <?php if ($visor_projects_select !== []) : ?>
                <div class="admin-sidebar__project visor-sidebar__project-select mt-2 px-1">
                    <label class="visually-hidden" for="visor-proyecto">Elegir proyecto</label>
                    <select id="visor-proyecto" class="form-select" title="<?= esc($visorProyectoSelectTitle, 'attr') ?>" aria-label="Lista de proyectos">
                        <option value="">— Elegir proyecto —</option>
                        <?php foreach ($visor_projects_select as $p) : ?>
                            <?php
                            $_pid = (int) ($p['id'] ?? 0);
                            if ($_pid < 1) {
                                continue;
                            }
                            $_n = trim((string) ($p['name'] ?? ''));
                            $_c = trim((string) ($p['city'] ?? ''));
                            $_s = trim((string) ($p['state'] ?? ''));
                            $_loc = ($_c !== '' || $_s !== '')
                                ? trim($_c . ($_c !== '' && $_s !== '' ? ', ' : '') . $_s)
                                : '';
                            $_optLabel = $_loc !== '' ? ($_n !== '' ? $_n . ' — ' . $_loc : $_loc) : $_n;
                            $_optTitle = $_optLabel;
                            ?>
                            <option value="<?= $_pid ?>"<?= $visorSelectedProjectId === $_pid ? ' selected' : '' ?> title="<?= esc($_optTitle, 'attr') ?>"><?= esc($_optLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($vid > 0) : ?>
                        <nav class="admin-sidebar__project-modules mt-2 pt-2" aria-label="Accesos del proyecto">
                            <ul class="admin-sidebar__tree list-unstyled mb-0" role="list">
                                <li>
                                    <a class="admin-sidebar__sublink<?= ($u === $vpp) ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $vid) ?>" title="Resumen">
                                        <i class="bi bi-info-circle admin-sidebar__sub-ico" aria-hidden="true"></i>
                                        <span class="admin-sidebar__text">Resumen</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="admin-sidebar__sublink<?= ($u === $vpp . '/barras') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $vid . '/barras') ?>" title="Sembrado de equipos">
                                        <i class="bi bi-columns-gap admin-sidebar__sub-ico" aria-hidden="true"></i>
                                        <span class="admin-sidebar__text">Sembrado de equipos</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="admin-sidebar__sublink<?= str_contains($u, $vpp . '/ducteria-cableado') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $vid . '/ducteria-cableado') ?>" title="Ductería">
                                        <i class="bi bi-diagram-3 admin-sidebar__sub-ico" aria-hidden="true"></i>
                                        <span class="admin-sidebar__text">Ductería</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="admin-sidebar__sublink<?= str_contains($u, $vpp . '/cableado') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $vid . '/cableado') ?>" title="Avance">
                                        <i class="bi bi-ethernet admin-sidebar__sub-ico" aria-hidden="true"></i>
                                        <span class="admin-sidebar__text">Avance</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="admin-sidebar__sublink<?= str_contains($u, $vpp . '/impresion') ? ' admin-sidebar__sublink--active' : '' ?>" href="<?= site_url('projects/' . $vid . '/impresion') ?>" title="Impresión">
                                        <i class="bi bi-printer admin-sidebar__sub-ico" aria-hidden="true"></i>
                                        <span class="admin-sidebar__text">Impresión</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-sidebar__footer">
            <button type="button" id="visorSidebarToggle" class="admin-sidebar__toggle" aria-expanded="<?= $visorCanvasLayout ? 'false' : 'true' ?>" aria-controls="visorSidebar" title="<?= $visorCanvasLayout ? 'Expandir menú' : 'Contraer menú' ?>">
                <i class="bi <?= $visorCanvasLayout ? 'bi-chevron-right' : 'bi-chevron-left' ?> admin-sidebar__toggle-icon" aria-hidden="true"></i>
                <span class="visually-hidden admin-sidebar__toggle-label"><?= $visorCanvasLayout ? 'Expandir menú lateral' : 'Contraer menú lateral' ?></span>
            </button>
        </div>
    </aside>

    <main id="visorMain" class="admin-main overflow-auto">
        <div class="container-fluid py-3 py-lg-4">
            <?= $this->include('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<script>
(function () {
  var KEY = 'obra.visorSidebarCollapsed';
  var aside = document.getElementById('visorSidebar');
  var btn = document.getElementById('visorSidebarToggle');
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

  var visorProyecto = document.getElementById('visor-proyecto');
  if (visorProyecto) {
    var visorDash = <?= json_encode(site_url('dashboard'), JSON_UNESCAPED_UNICODE) ?>;
    var visorProjBase = <?= json_encode(rtrim(site_url('projects'), '/'), JSON_UNESCAPED_UNICODE) ?>;
    visorProyecto.addEventListener('change', function () {
      if (!this.value) {
        location.href = visorDash;
        return;
      }
      location.href = visorProjBase + '/' + this.value;
    });
  }
})();
</script>
<?= $this->include('partials/scripts_bootstrap') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>

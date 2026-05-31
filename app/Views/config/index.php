<?= $this->extend($layout ?? 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <h1 class="h3 mb-0">Configuración</h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('dashboard') ?>">Volver al inicio</a>
</div>
<p class="text-muted small mb-4">Catálogos y listas maestras (personas, tipos y espacios de obra).</p>

<h2 class="h6 text-uppercase text-muted mb-3">Personas y roles</h2>
<div class="row g-3 mb-2">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Arquitectos</h3>
                <p class="text-muted small flex-grow-1">Arquitecto encargado en cada proyecto.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/arquitectos')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Responsables</h3>
                <p class="text-muted small flex-grow-1">Responsables de obra por proyecto.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/responsables')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
</div>

<h2 class="h6 text-uppercase text-muted mb-3 mt-4">Marcas</h2>
<div class="row g-3 mb-2">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Marcas</h3>
                <p class="text-muted small flex-grow-1">Marcas de proyecto; el alta de proyecto toma la marca como nombre visible.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/marcas')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
</div>

<h2 class="h6 text-uppercase text-muted mb-3 mt-4">Ambientes, barras y equipos</h2>
<div class="row g-3 mb-2">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Ambientes</h3>
                <p class="text-muted small flex-grow-1">Espacios o zonas de la obra.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/ambientes')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Barras</h3>
                <p class="text-muted small flex-grow-1">Catálogo global de barras, sin depender de un ambiente.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/barras')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Equipos POS</h3>
                <p class="text-muted small flex-grow-1">Tipos o nombres de equipo para catálogo y plano.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/equipos')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Equipos WiFi</h3>
                <p class="text-muted small flex-grow-1">Repetidores que aparecen en el icono Wi‑Fi del plano para arrastrar al mapa.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/equipos-wifi')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Equipos CCTV</h3>
                <p class="text-muted small flex-grow-1">Cámaras y equipos de vídeo: misma pantalla que Equipos POS; en el plano se colocan desde el catálogo de CCTV.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/equipos-cctv')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Equipos de red</h3>
                <p class="text-muted small flex-grow-1">Misma ficha que Equipos POS (nombre, icono SVG, estatus); lista maestra de equipamiento de red (p. ej. switches, routers de obra).</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/equipos-instalacion')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Tipos de rack</h3>
                <p class="text-muted small flex-grow-1">Catálogo de tipos de rack (como Equipos POS: icono SVG, nombre, estatus y cantidad de unidades U).</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/rack')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Material de ductería</h3>
                <p class="text-muted small flex-grow-1">Catálogo de materiales o productos para ductería.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/tipos-ducteria')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
</div>

<h2 class="h6 text-uppercase text-muted mb-3 mt-4">Tipos y clasificaciones</h2>
<div class="row g-3">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Tipos de proyectos</h3>
                <p class="text-muted small flex-grow-1">Clasificación de proyectos.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/tipos-proyecto')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <h3 class="h5 mb-2">Tipos de contratos de internet</h3>
                <p class="text-muted small flex-grow-1">Modalidades de contrato de servicio.</p>
                <a class="btn btn-primary align-self-start mt-2" href="<?= site_url('admin/quitar-proyecto?next=' . rawurlencode('admin/configuracion/tipos-contrato-internet')) ?>">Gestionar</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

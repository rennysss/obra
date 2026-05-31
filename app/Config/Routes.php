<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Estáticos: respaldo si Apache no sirve public/assets. Sin "/$1" en el handler:
// si no, el router parte "css/app.css" y rompe la llamada a serve().
$routes->get('assets/(:any)', 'StaticAssetController::serve');
$routes->get('uploads/(:any)', 'StaticAssetController::serveUploads');

// Raíz de public/ (manifest, favicon): en hosting compartido suele ir todo a index.php.
$routes->get('site.webmanifest', 'StaticAssetController::webmanifest');
$routes->get('favicon.svg', 'StaticAssetController::faviconSvg');
$routes->get('favicon.ico', 'StaticAssetController::faviconIco');
$routes->get('robots.txt', 'StaticAssetController::robotsTxt');

$routes->get('/', static function () {
    if (session()->get('auth')) {
        return redirect()->to(site_url('dashboard'));
    }

    return redirect()->to(site_url('login'));
});

$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::loginForm');
    $routes->post('login', 'AuthController::loginAttempt');
});

$routes->get('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('', ['filter' => ['auth', 'visor_readonly', 'instalador_write']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::index');

    $routes->get('notifications/json', 'NotificationsController::indexJson');
    $routes->post('notifications/(:num)/leer', 'NotificationsController::markRead/$1');

    $routes->get('perfil', 'AdminController::perfil');
    $routes->post('perfil', 'AdminController::updatePerfil');

    // Selector de proyecto en sidebar (admin e instalador; no solo filtro admin).
    $routes->get('admin/quitar-proyecto', 'AdminController::quitarProyecto');
    $routes->get('admin/seleccionar-proyecto/(:num)', 'AdminController::seleccionarProyecto/$1');

    $routes->get('projects', 'ProjectsController::index');
    $routes->get('projects/new', 'ProjectsController::createForm', ['filter' => 'admin']);
    $routes->post('projects/new', 'ProjectsController::store', ['filter' => 'admin']);
    $routes->get('projects/(:num)', 'ProjectsController::show/$1');
    $routes->post('projects/(:num)/detalles', 'ProjectsController::updateDetails/$1', ['filter' => 'admin']);
    $routes->post('projects/(:num)/avance', 'ProjectsController::updateAvance/$1', ['filter' => 'admin']);
    $routes->post('projects/(:num)/internet', 'ProjectsController::updateInternet/$1', ['filter' => 'admin']);

    $routes->get('projects/(:num)/plano', 'FloorplanController::show/$1');
    $routes->get('projects/(:num)/barras', 'FloorplanController::barras/$1');
    $routes->get('projects/(:num)/inventario', 'FloorplanController::inventory/$1');
    $routes->post('projects/(:num)/plano/upload', 'FloorplanController::upload/$1');
    $routes->post('projects/(:num)/plano/scale', 'FloorplanController::saveScale/$1');
    $routes->post('projects/(:num)/plano/dimensiones', 'FloorplanController::saveDimensions/$1', ['filter' => 'admin']);
    $routes->get('projects/(:num)/plano/imagen', 'FloorplanController::image/$1');
    $routes->match(['GET', 'POST'], 'projects/(:num)/plano/placements', 'FloorplanController::placementsJson/$1');
    $routes->post('projects/(:num)/plano/solicitudes-cambio', 'PlanPlacementRequestsController::store/$1');
    $routes->post('projects/(:num)/plano/solicitudes-cambio/(:num)/aprobar', 'PlanPlacementRequestsController::approve/$1/$2', ['filter' => 'admin']);
    $routes->post('projects/(:num)/plano/solicitudes-cambio/(:num)/rechazar', 'PlanPlacementRequestsController::reject/$1/$2', ['filter' => 'admin']);

    $routes->get('projects/(:num)/rack', 'RackController::index/$1');
    $routes->post('projects/(:num)/rack', 'RackController::store/$1');
    $routes->post('projects/(:num)/rack/item/(:num)/position', 'RackController::moveItemPosition/$1/$2');
    $routes->post('projects/(:num)/rack/item/(:num)/height', 'RackController::setItemHeight/$1/$2');
    $routes->post('projects/(:num)/rack/delete/(:num)', 'RackController::delete/$1/$2');

    $routes->get('projects/(:num)/cableado', 'CableadoController::index/$1');
    $routes->post('projects/(:num)/cableado/progreso', 'CableadoController::saveProgress/$1');

    $routes->get('projects/(:num)/ducteria-cableado', 'DuctCableController::index/$1');
    $routes->post('projects/(:num)/ducteria-cableado', 'DuctCableController::store/$1');
    $routes->post('projects/(:num)/ducteria-cableado/(:num)', 'DuctCableController::update/$1/$2');
    $routes->post('projects/(:num)/ducteria-cableado/delete/(:num)', 'DuctCableController::delete/$1/$2');

    $routes->get('projects/(:num)/impresion', 'ProjectsController::impresion/$1');
    $routes->get('projects/(:num)/impresion/pdf', 'ProjectsController::impresionPdf/$1');

    $routes->get('projects/(:num)/colaboradores', 'ProjectUsersController::edit/$1', ['filter' => 'admin']);
    $routes->post('projects/(:num)/colaboradores', 'ProjectUsersController::save/$1', ['filter' => 'admin']);

    $routes->group('admin', ['filter' => 'admin'], static function (RouteCollection $routes): void {
        // Heredan el filtro `auth` del grupo padre; aquí solo `admin`.
        $routes->get('perfil', static function () {
            return redirect()->to(site_url('perfil'));
        });

        $routes->get('configuracion', 'ConfiguracionController::index');
        $routes->get('configuracion/arquitectos', 'ArchitectsController::index');
        $routes->get('configuracion/arquitectos/nuevo', 'ArchitectsController::create');
        $routes->post('configuracion/arquitectos/nuevo', 'ArchitectsController::store');
        $routes->get('configuracion/arquitectos/(:num)/editar', 'ArchitectsController::edit/$1');
        $routes->post('configuracion/arquitectos/(:num)/editar', 'ArchitectsController::update/$1');
        $routes->post('configuracion/arquitectos/(:num)/eliminar', 'ArchitectsController::delete/$1');

        $routes->get('configuracion/responsables', 'SiteManagersController::index');
        $routes->get('configuracion/responsables/nuevo', 'SiteManagersController::create');
        $routes->post('configuracion/responsables/nuevo', 'SiteManagersController::store');
        $routes->get('configuracion/responsables/(:num)/editar', 'SiteManagersController::edit/$1');
        $routes->post('configuracion/responsables/(:num)/editar', 'SiteManagersController::update/$1');
        $routes->post('configuracion/responsables/(:num)/eliminar', 'SiteManagersController::delete/$1');

        $routes->get('configuracion/ambientes', 'AmbientesController::index');
        $routes->get('configuracion/ambientes/nuevo', 'AmbientesController::create');
        $routes->post('configuracion/ambientes/nuevo', 'AmbientesController::store');
        $routes->get('configuracion/ambientes/(:num)/editar', 'AmbientesController::edit/$1');
        $routes->post('configuracion/ambientes/(:num)/editar', 'AmbientesController::update/$1');
        $routes->post('configuracion/ambientes/(:num)/eliminar', 'AmbientesController::delete/$1');

        $routes->get('configuracion/barras', 'BarrasController::index');
        $routes->get('configuracion/barras/nuevo', 'BarrasController::create');
        $routes->post('configuracion/barras/nuevo', 'BarrasController::store');
        $routes->get('configuracion/barras/(:num)/editar', 'BarrasController::edit/$1');
        $routes->post('configuracion/barras/(:num)/editar', 'BarrasController::update/$1');
        $routes->post('configuracion/barras/(:num)/eliminar', 'BarrasController::delete/$1');

        $routes->get('configuracion/equipos', 'EquiposController::index');
        $routes->get('configuracion/equipos/nuevo', 'EquiposController::create');
        $routes->post('configuracion/equipos/nuevo', 'EquiposController::store');
        $routes->get('configuracion/equipos/(:num)/editar', 'EquiposController::edit/$1');
        $routes->post('configuracion/equipos/(:num)/editar', 'EquiposController::update/$1');
        $routes->post('configuracion/equipos/(:num)/eliminar', 'EquiposController::delete/$1');

        $routes->get('configuracion/equipos-wifi', 'EquiposWifiController::index');
        $routes->get('configuracion/equipos-wifi/nuevo', 'EquiposWifiController::create');
        $routes->post('configuracion/equipos-wifi/nuevo', 'EquiposWifiController::store');
        $routes->get('configuracion/equipos-wifi/(:num)/editar', 'EquiposWifiController::edit/$1');
        $routes->post('configuracion/equipos-wifi/(:num)/editar', 'EquiposWifiController::update/$1');
        $routes->post('configuracion/equipos-wifi/(:num)/eliminar', 'EquiposWifiController::delete/$1');

        $routes->get('configuracion/equipos-instalacion', 'EquiposInstalacionController::index');
        $routes->get('configuracion/equipos-instalacion/nuevo', 'EquiposInstalacionController::create');
        $routes->post('configuracion/equipos-instalacion/nuevo', 'EquiposInstalacionController::store');
        $routes->get('configuracion/equipos-instalacion/(:num)/editar', 'EquiposInstalacionController::edit/$1');
        $routes->post('configuracion/equipos-instalacion/(:num)/editar', 'EquiposInstalacionController::update/$1');
        $routes->post('configuracion/equipos-instalacion/(:num)/eliminar', 'EquiposInstalacionController::delete/$1');

        $routes->get('configuracion/rack', 'RackConfigController::index');
        $routes->get('configuracion/rack/nuevo', 'RackConfigController::create');
        $routes->post('configuracion/rack/nuevo', 'RackConfigController::store');
        $routes->get('configuracion/rack/(:num)/editar', 'RackConfigController::edit/$1');
        $routes->post('configuracion/rack/(:num)/editar', 'RackConfigController::update/$1');
        $routes->post('configuracion/rack/(:num)/eliminar', 'RackConfigController::delete/$1');

        $routes->get('configuracion/equipos-cctv', 'EquiposCCTVController::index');
        $routes->get('configuracion/equipos-cctv/nuevo', 'EquiposCCTVController::create');
        $routes->post('configuracion/equipos-cctv/nuevo', 'EquiposCCTVController::store');
        $routes->get('configuracion/equipos-cctv/(:num)/editar', 'EquiposCCTVController::edit/$1');
        $routes->post('configuracion/equipos-cctv/(:num)/editar', 'EquiposCCTVController::update/$1');
        $routes->post('configuracion/equipos-cctv/(:num)/eliminar', 'EquiposCCTVController::delete/$1');

        $routes->get('configuracion/marcas', 'MarcasController::index');
        $routes->get('configuracion/marcas/nuevo', 'MarcasController::create');
        $routes->post('configuracion/marcas/nuevo', 'MarcasController::store');
        $routes->get('configuracion/marcas/(:num)/editar', 'MarcasController::edit/$1');
        $routes->post('configuracion/marcas/(:num)/editar', 'MarcasController::update/$1');
        $routes->post('configuracion/marcas/(:num)/eliminar', 'MarcasController::delete/$1');

        $routes->get('configuracion/tipos-proyecto', 'TiposProyectoController::index');
        $routes->get('configuracion/tipos-proyecto/nuevo', 'TiposProyectoController::create');
        $routes->post('configuracion/tipos-proyecto/nuevo', 'TiposProyectoController::store');
        $routes->get('configuracion/tipos-proyecto/(:num)/editar', 'TiposProyectoController::edit/$1');
        $routes->post('configuracion/tipos-proyecto/(:num)/editar', 'TiposProyectoController::update/$1');
        $routes->post('configuracion/tipos-proyecto/(:num)/eliminar', 'TiposProyectoController::delete/$1');

        $routes->get('configuracion/tipos-contrato-internet', 'TiposContratoInternetController::index');
        $routes->get('configuracion/tipos-contrato-internet/nuevo', 'TiposContratoInternetController::create');
        $routes->post('configuracion/tipos-contrato-internet/nuevo', 'TiposContratoInternetController::store');
        $routes->get('configuracion/tipos-contrato-internet/(:num)/editar', 'TiposContratoInternetController::edit/$1');
        $routes->post('configuracion/tipos-contrato-internet/(:num)/editar', 'TiposContratoInternetController::update/$1');
        $routes->post('configuracion/tipos-contrato-internet/(:num)/eliminar', 'TiposContratoInternetController::delete/$1');

        $routes->get('configuracion/tipos-ducteria', 'TiposDucteriaController::index');
        $routes->get('configuracion/tipos-ducteria/nuevo', 'TiposDucteriaController::create');
        $routes->post('configuracion/tipos-ducteria/nuevo', 'TiposDucteriaController::store');
        $routes->get('configuracion/tipos-ducteria/(:num)/editar', 'TiposDucteriaController::edit/$1');
        $routes->post('configuracion/tipos-ducteria/(:num)/editar', 'TiposDucteriaController::update/$1');
        $routes->post('configuracion/tipos-ducteria/(:num)/eliminar', 'TiposDucteriaController::delete/$1');
    });
});

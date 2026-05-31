<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Restringe escritura del rol instalador a rutas permitidas (ductería, cableado, solicitudes de plano, perfil).
 */
class InstaladorWriteFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return null;
        }

        $auth = session()->get('auth');
        if (! is_array($auth) || ($auth['role'] ?? '') !== 'instalador') {
            return null;
        }

        $path = trim((string) $request->getUri()->getPath(), '/');

        $allowed = [
            '#(^|/)perfil$#',
            '#^projects/\d+/ducteria-cableado#',
            '#^projects/\d+/cableado/progreso$#',
            '#^projects/\d+/plano/placements$#',
            '#^projects/\d+/plano/solicitudes-cambio$#',
            '#^notifications/\d+/leer$#',
        ];

        foreach ($allowed as $pattern) {
            if (preg_match($pattern, $path) === 1) {
                return null;
            }
        }

        if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return service('response')->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Tu rol de instalador no puede realizar esta acción.',
            ]);
        }

        return redirect()->to(site_url('dashboard'))->with('error', 'Tu rol de instalador no puede realizar esta acción.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}

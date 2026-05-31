<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Bloquea métodos de escritura para usuarios con rol «visor» (solo lectura en servidor).
 */
class VisorReadOnlyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return null;
        }

        $path = trim((string) $request->getUri()->getPath(), '/');
        if (preg_match('#(^|/)perfil$#', $path) === 1) {
            return null;
        }

        $auth = session()->get('auth');
        if (! is_array($auth) || ($auth['role'] ?? '') !== 'visor') {
            return null;
        }

        return redirect()->to(site_url('dashboard'))->with('error', 'Tu cuenta es solo lectura (visor).');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}

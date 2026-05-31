<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Sirve archivos bajo public/assets y public/uploads cuando la petición llega al front controller
 * (p. ej. hosting sin DocumentRoot en public/ o reglas de rewrite que no exponen estáticos).
 */
class StaticAssetController extends BaseController
{
    /** Extensiones permitidas (evita exponer .php u otros binarios). */
    private const ALLOWED_EXT = [
        'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'txt', 'map', 'woff2', 'pdf',
    ];

    public function webmanifest(): ResponseInterface
    {
        return $this->servePublicRootFile('site.webmanifest', 'application/manifest+json; charset=UTF-8');
    }

    public function faviconSvg(): ResponseInterface
    {
        return $this->servePublicRootFile('favicon.svg', 'image/svg+xml');
    }

    public function faviconIco(): ResponseInterface
    {
        return $this->servePublicRootFile('favicon.ico', 'image/x-icon');
    }

    public function robotsTxt(): ResponseInterface
    {
        return $this->servePublicRootFile('robots.txt', 'text/plain; charset=UTF-8');
    }

    /**
     * Archivos en la raíz de public/ cuando el hosting envía todo a index.php.
     */
    private function servePublicRootFile(string $basename, string $contentType): ResponseInterface
    {
        if (! preg_match('/^[a-z0-9._-]+$/i', $basename)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $publicRoot = realpath(FCPATH);
        if ($publicRoot === false) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $full = realpath($publicRoot . DIRECTORY_SEPARATOR . $basename);
        if ($full === false || ! str_starts_with($full, $publicRoot) || ! is_file($full) || ! is_readable($full)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $body = file_get_contents($full);
        if ($body === false) {
            return $this->response->setStatusCode(500)->setBody('Error al leer el recurso');
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody($body);
    }

    public function serve(): ResponseInterface
    {
        // La ruta relativa debe salir del URI (no del parámetro de ruta): con "serve/$1"
        // CodeIgniter reparte "css/app.css" en varios segmentos y la acción falla (404).
        $routePath = ltrim($this->request->getUri()->getRoutePath(), '/');
        if (! str_starts_with($routePath, 'assets/')) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $relativePath = substr($routePath, strlen('assets/'));

        return $this->serveUnderPublicUploadsOrAssets('assets', $relativePath);
    }

    /**
     * Iconos y avatares bajo public/uploads cuando Apache envía la petición a index.php.
     */
    public function serveUploads(): ResponseInterface
    {
        $routePath = ltrim($this->request->getUri()->getRoutePath(), '/');
        if (! str_starts_with($routePath, 'uploads/')) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $relativePath = substr($routePath, strlen('uploads/'));

        return $this->serveUnderPublicUploadsOrAssets('uploads', $relativePath);
    }

    /**
     * @param 'assets'|'uploads' $rootKind
     */
    private function serveUnderPublicUploadsOrAssets(string $rootKind, string $relativePath): ResponseInterface
    {
        $relativePath = rawurldecode($relativePath);
        $relativePath = str_replace('\\', '/', $relativePath);
        $relativePath = ltrim($relativePath, '/');

        if ($relativePath === '' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $ext = strtolower((string) pathinfo($relativePath, PATHINFO_EXTENSION));
        if (! in_array($ext, self::ALLOWED_EXT, true)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $baseDir = $rootKind === 'uploads'
            ? realpath(FCPATH . 'uploads')
            : realpath(FCPATH . 'assets');
        if ($baseDir === false) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $full = realpath($baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($full === false || ! str_starts_with($full, $baseDir)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        if (! is_file($full) || ! is_readable($full)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $body = file_get_contents($full);
        if ($body === false) {
            return $this->response->setStatusCode(500)->setBody('Error al leer el recurso');
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', self::mimeForExt($ext))
            ->setHeader('Cache-Control', 'public, max-age=2592000')
            ->setBody($body);
    }

    private static function mimeForExt(string $ext): string
    {
        return match ($ext) {
            'css'   => 'text/css; charset=UTF-8',
            'js'    => 'application/javascript; charset=UTF-8',
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'jpg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'webp'  => 'image/webp',
            'ico'   => 'image/x-icon',
            'txt'   => 'text/plain; charset=UTF-8',
            'map'   => 'application/json; charset=UTF-8',
            'woff2' => 'font/woff2',
            'pdf'   => 'application/pdf',
            default => 'application/octet-stream',
        };
    }
}

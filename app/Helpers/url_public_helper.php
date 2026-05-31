<?php

declare(strict_types=1);

/**
 * URL para archivos bajo public/uploads (avatares, iconos SVG, etc.).
 *
 * Con DocumentRoot en la raíz del repo (Bluehost), la URL debe incluir /public/
 * p. ej. https://dominio.com/public/uploads/avatars/foto.jpg
 *
 * Con baseURL que ya termina en /public (MAMP …/obra/public), no se duplica el segmento.
 */
if (! function_exists('upload_url')) {
    function upload_url(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($relativePath === '') {
            return rtrim(base_url(), '/') . '/';
        }

        $base = rtrim(base_url(), '/');
        if (str_ends_with($base, '/public')) {
            return $base . '/' . $relativePath;
        }

        return $base . '/public/' . $relativePath;
    }
}

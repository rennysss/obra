<?php

declare(strict_types=1);

/**
 * Plano embebido en PDF (Dompdf): raster + marcadores en coords. de imagen natural.
 *
 * @see public/assets/js/plan.js (meta.plan_anchor.ix/iy)
 */

if (! function_exists('floorplan_pdf_normalize_meta')) {
    /** @param mixed $meta */
    function floorplan_pdf_normalize_meta($meta): array
    {
        if ($meta === null) {
            return [];
        }
        if (is_array($meta)) {
            return $meta;
        }
        if (is_string($meta) && $meta !== '') {
            $d = json_decode($meta, true);

            return is_array($d) ? $d : [];
        }

        return [];
    }
}

if (! function_exists('floorplan_pdf_load_raster')) {
    /**
     * Carga PNG/JPG/WebP del plano para data URI.
     *
     * @return array{mime:string,w:int,h:int,data_uri:string}|null
     */
    function floorplan_pdf_load_raster(?string $floorplanRelative): ?array
    {
        $rel = trim((string) $floorplanRelative);
        if ($rel === '') {
            return null;
        }
        if (str_contains($rel, '..') || str_starts_with($rel, DIRECTORY_SEPARATOR) || str_starts_with($rel, '/')) {
            return null;
        }
        if (! preg_match('#\\.(png|jpe?g|webp|gif)$#i', $rel)) {
            return null;
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
        if (! is_readable($path)) {
            return null;
        }

        $info = @getimagesize($path);
        if (! is_array($info) || ($info[0] ?? 0) < 2 || ($info[1] ?? 0) < 2) {
            return null;
        }

        $mime = (string) ($info['mime'] ?? '');
        if ($mime === '' || ! str_starts_with($mime, 'image/')) {
            $mime = mime_content_type($path) ?: 'image/png';
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        $w       = (int) $info[0];
        $h       = (int) $info[1];
        $outMime = $mime;
        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);

        /*
         * Dompdf a veces no pinta WebP/GIF en <img> según versión/extensiones.
         * Pasamos a PNG con GD cuando sea posible (misma resolución).
         */
        if (in_array($mime, ['image/webp', 'image/gif'], true) && function_exists('imagecreatefromstring')) {
            $im = @imagecreatefromstring($raw);
            if ($im !== false) {
                imagesavealpha($im, true);
                ob_start();
                imagepng($im, null, 6);
                imagedestroy($im);
                $pngBytes = ob_get_clean();
                if (is_string($pngBytes) && $pngBytes !== '') {
                    $outMime = 'image/png';
                    $dataUri = 'data:image/png;base64,' . base64_encode($pngBytes);
                }
            }
        }

        return [
            'mime'     => $outMime,
            'w'        => $w,
            'h'        => $h,
            'data_uri' => $dataUri,
        ];
    }
}

if (! function_exists('floorplan_pdf_normalize_bootstrap_icon_slug')) {
    /** Misma idea que normalizeBootstrapIconSlug en public/assets/js/plan.js */
    function floorplan_pdf_normalize_bootstrap_icon_slug(string $raw): string
    {
        $s = strtolower(trim($raw));
        $s = preg_replace('/\s+/', '-', $s) ?? $s;
        $s = preg_replace('/\bbi\s+bi-/i', 'bi-', $s) ?? $s;
        $s = preg_replace('/\bbi\s+/i', '', $s) ?? $s;
        while (str_starts_with($s, 'bi-')) {
            $s = substr($s, 3);
        }

        return preg_replace('/[^a-z0-9-]/', '', $s) ?? '';
    }
}

if (! function_exists('floorplan_pdf_http_get_limited')) {
    function floorplan_pdf_http_get_limited(string $url, int $timeoutSec = 10, int $maxBytes = 524288): ?string
    {
        if (preg_match('#^https?://#i', $url) !== 1) {
            return null;
        }
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeoutSec,
                'header'  => "User-Agent: ObraPDF/1.0\r\nAccept: image/svg+xml,image/*,*/*\r\n",
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if (! is_string($body) || $body === '') {
            return null;
        }
        if (strlen($body) > $maxBytes) {
            return null;
        }

        return $body;
    }
}

if (! function_exists('floorplan_pdf_sanitize_svg_snippet')) {
    function floorplan_pdf_sanitize_svg_snippet(string $svg): string
    {
        $clean = preg_replace('#<script\\b[^>]*>.*?</script>#is', '', $svg);

        return is_string($clean) && $clean !== '' ? $clean : $svg;
    }
}

if (! function_exists('floorplan_pdf_rsvg_svg_to_png')) {
    function floorplan_pdf_rsvg_svg_to_png(string $svg, int $w, int $h): ?string
    {
        if (! function_exists('proc_open')) {
            return null;
        }

        $bin = null;
        foreach ([
            '/opt/homebrew/bin/rsvg-convert',
            '/usr/local/bin/rsvg-convert',
            '/usr/bin/rsvg-convert',
        ] as $candidate) {
            if (@is_executable($candidate)) {
                $bin = $candidate;
                break;
            }
        }
        if ($bin === null && function_exists('shell_exec')) {
            $resolved = trim((string) shell_exec('command -v rsvg-convert 2>/dev/null'));
            if ($resolved !== '' && @is_executable($resolved)) {
                $bin = $resolved;
            }
        }
        if ($bin === null || $bin === '') {
            return null;
        }

        $w = max(16, min(512, $w));
        $h = max(16, min(512, $h));

        $proc = @proc_open(
            [$bin, '-w', (string) $w, '-h', (string) $h, '-f', 'png', '-o', '-', '-'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            null
        );

        if (! is_resource($proc)) {
            return null;
        }

        fwrite($pipes[0], $svg);
        fclose($pipes[0]);

        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);

        return (is_string($out) && $out !== '') ? $out : null;
    }
}

if (! function_exists('floorplan_pdf_magick_cli_svg_to_png')) {
    /** ImageMagick v7 (`magick`) sin extensión PHP Imagick. */
    function floorplan_pdf_magick_cli_svg_to_png(string $svg, int $w, int $h): ?string
    {
        if (! function_exists('proc_open')) {
            return null;
        }

        $bin = null;
        foreach (['/opt/homebrew/bin/magick', '/usr/local/bin/magick', '/usr/bin/magick'] as $c) {
            if (@is_executable($c)) {
                $bin = $c;
                break;
            }
        }
        if ($bin === null && function_exists('shell_exec')) {
            $resolved = trim((string) shell_exec('command -v magick 2>/dev/null'));
            if ($resolved !== '' && @is_executable($resolved)) {
                $bin = $resolved;
            }
        }
        if ($bin === null || $bin === '') {
            return null;
        }

        $w = max(16, min(512, $w));
        $h = max(16, min(512, $h));

        $proc = @proc_open(
            [$bin, '-background', 'none', '-density', '192', 'svg:-', '-resize', $w . 'x' . $h, 'png:-'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            null
        );

        if (! is_resource($proc)) {
            return null;
        }

        fwrite($pipes[0], $svg);
        fclose($pipes[0]);

        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);

        return (is_string($out) && $out !== '') ? $out : null;
    }
}

if (! function_exists('floorplan_pdf_svg_markup_to_png_bytes')) {
    /**
     * Convierte un documento/snippet SVG a PNG (Imagick · rsvg · magick). Sin data: scheme.
     */
    function floorplan_pdf_svg_markup_to_png_bytes(string $svgMarkup, int $targetW, int $targetH): ?string
    {
        $tw = max(32, min(12000, $targetW));
        $th = max(32, min(12000, $targetH));

        $svg = floorplan_pdf_sanitize_svg_snippet($svgMarkup);
        if (! str_contains(ltrim($svg), '<svg')) {
            return null;
        }

        if (extension_loaded('imagick')) {
            try {
                $magick = new \Imagick();
                $magick->setBackgroundColor(new \ImagickPixel('transparent'));
                $magick->setResolution(144, 144);
                $magick->readImageBlob($svg);
                $magick->setImageFormat('png');
                $magick->resizeImage($tw, $th, \Imagick::FILTER_LANCZOS, 1, true);
                $blob = $magick->getImageBlob();
                $magick->clear();
                $magick->destroy();
                if (is_string($blob) && $blob !== '') {
                    return $blob;
                }
            } catch (\Throwable) {
                // probamos CLI
            }
        }

        $png = floorplan_pdf_rsvg_svg_to_png($svg, $tw, $th);
        if (! is_string($png) || $png === '') {
            $png = floorplan_pdf_magick_cli_svg_to_png($svg, $tw, $th);
        }

        return (is_string($png) && $png !== '') ? $png : null;
    }
}

if (! function_exists('floorplan_pdf_rack_svg_to_png_data_uri')) {
    /**
     * Rack completo como PNG para Dompdf (el SVG grande se imprime como texto suelto en muchos PDF).
     *
     * @return non-empty-string|null data:image/png;base64,...
     */
    function floorplan_pdf_rack_svg_to_png_data_uri(string $rackSvg, int $targetRasterWidth = 1380): ?string
    {
        $rackSvg       = preg_replace('#<\?xml[^>]*\?>#', '', $rackSvg) ?? $rackSvg;
        $targetRasterW = max(520, min(2200, $targetRasterWidth));
        $vbW = null;
        $vbH = null;
        if (preg_match('/viewBox\s*=\s*"([^"]+)"/i', $rackSvg, $mv)) {
            $bits = preg_split('/\s+/', trim(str_replace(',', ' ', $mv[1])));
            if ($bits !== false && count($bits) >= 4 && is_numeric($bits[2]) && is_numeric($bits[3])) {
                $vbW = (float) $bits[2];
                $vbH = (float) $bits[3];
            }
        }
        if (($vbW === null || $vbH === null || $vbW < 1.0 || $vbH < 1.0) && preg_match('/<svg[^>]*\bwidth="\s*(\d+)\s*"[^>]*\bheight="\s*(\d+)\s*"/is', $rackSvg, $ma)) {
            $vbW = (float) $ma[1];
            $vbH = (float) $ma[2];
        }
        if ($vbW === null || $vbH === null || $vbW < 1.0) {
            return null;
        }
        $targetRasterH = (int) max(280, min(14000, round($targetRasterW * ($vbH / $vbW))));

        $pngBytes = floorplan_pdf_svg_markup_to_png_bytes($rackSvg, $targetRasterW, $targetRasterH);

        return (is_string($pngBytes) && $pngBytes !== '') ? 'data:image/png;base64,' . base64_encode($pngBytes) : null;
    }
}

if (! function_exists('floorplan_pdf_markers_dompdf_cells')) {
    /**
     * Marcadores para capa HTML (tabla posición relativa) — Dompdf no pinta bien overlay SVG sobre el plano.
     *
     * @param list<array<string, mixed>> $markers
     * @param array{stroke:string,fill:string}    $theme
     *
     * @return list<array{lp:string,tp:string,rot:string,lab:string,icon:string,icon_px:int,dot_px:int,stk:string,fil:string}>
     */
    function floorplan_pdf_markers_dompdf_cells(array $markers, int $nw, int $nh, array $theme): array
    {
        $nw = max(1, $nw);
        $nh = max(1, $nh);

        /** @phpstan-ignore-next-line */
        $refPx = min(960, max(440, (int) round($nw * 0.42)));

        $out = [];

        foreach ($markers as $m) {
            $cx   = (float) ($m['x'] ?? 0);
            $cy   = (float) ($m['y'] ?? 0);
            $rot  = (float) ($m['rotation'] ?? 0);
            $iw   = (float) ($m['icon_w'] ?? 36.0);
            $lab  = (string) ($m['label'] ?? '');
            $icon = trim((string) ($m['icon_uri'] ?? ''));

            $iconPx = max(14, min(78, (int) round($iw * ($refPx / $nw))));
            $dotPx  = max(12, min(40, (int) round(min($nw, $nh) * 0.007)));

            $out[] = [
                'lp'      => number_format(($cx / $nw) * 100, 5, '.', ''),
                'tp'      => number_format(($cy / $nh) * 100, 5, '.', ''),
                'rot'     => number_format(is_finite($rot) ? $rot : 0.0, 2, '.', ''),
                'lab'     => mb_strlen($lab) > 40 ? mb_substr($lab, 0, 37) . '…' : $lab,
                'icon'    => $icon,
                'icon_px' => $iconPx,
                'dot_px'  => $dotPx,
                'stk'     => (string) ($theme['stroke'] ?? '#2563eb'),
                'fil'     => (string) ($theme['fill'] ?? 'rgba(37,99,235,0.35)'),
            ];
        }

        return $out;
    }
}

if (! function_exists('floorplan_pdf_icon_payload_to_png_data_uri')) {
    /**
     * URI data: para <img> en el HTML del PDF.
     * Preferimos PNG (raster) para uniformidad; si falla la conversión SVG→PNG (sin Imagick/rsvg/magick),
     * Dompdf 3 puede dibujar SVG en <img> vía addSvgFromFile; usamos data:image/svg+xml;base64,...
     *
     * @return non-empty-string|null data:image/png;base64,... o data:image/svg+xml;base64,...
     */
    function floorplan_pdf_icon_payload_to_png_data_uri(string $body, bool $isSvg, int $targetW, int $targetH): ?string
    {
        $tw = max(16, min(384, $targetW));
        $th = max(16, min(384, $targetH));

        if (! $isSvg) {
            if (! function_exists('imagecreatefromstring')) {
                return null;
            }
            $im = @imagecreatefromstring($body);
            if ($im === false) {
                return null;
            }
            imagesavealpha($im, true);
            if (function_exists('imagescale')) {
                $sc = @imagescale($im, $tw, $th, IMG_BILINEAR_FIXED);
                if ($sc !== false) {
                    imagedestroy($im);
                    $im = $sc;
                }
            }

            ob_start();
            imagepng($im);
            imagedestroy($im);
            $png = ob_get_clean();
            if ($png === false || $png === '') {
                return null;
            }

            return 'data:image/png;base64,' . base64_encode($png);
        }

        $pngBytes = floorplan_pdf_svg_markup_to_png_bytes($body, $tw, $th);

        if ($pngBytes !== null && $pngBytes !== '') {
            return 'data:image/png;base64,' . base64_encode($pngBytes);
        }

        $svgClean = floorplan_pdf_sanitize_svg_snippet($body);
        if (str_contains(ltrim($svgClean), '<svg')) {
            return 'data:image/svg+xml;base64,' . base64_encode($svgClean);
        }

        return null;
    }
}

if (! function_exists('floorplan_pdf_resolve_placement_icon_payload')) {
    /**
     * @return array{body:string,is_svg:bool}|null
     */
    function floorplan_pdf_resolve_placement_icon_payload(array $meta): ?array
    {
        $svgRaw = trim((string) ($meta['equipo_icon_svg'] ?? ''));
        $bsRaw  = trim((string) ($meta['equipo_icon_bootstrap'] ?? ''));

        if ($svgRaw !== '') {
            if (str_contains($svgRaw, '<svg')) {
                return ['body' => floorplan_pdf_sanitize_svg_snippet($svgRaw), 'is_svg' => true];
            }

            if (preg_match('#^uploads/equipo-icons/#i', $svgRaw) === 1) {
                $rel = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $svgRaw);
                if ($rel === '' || str_contains($rel, '..')) {
                    return null;
                }
                $normPath = str_replace('\\', '/', $svgRaw);
                if (! preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.(?:svg|png|jpe?g|webp)$#i', $normPath)) {
                    return null;
                }
                $path = FCPATH . $rel;
                if (! is_readable($path)) {
                    return null;
                }
                $raw = @file_get_contents($path);
                if ($raw === false || $raw === '') {
                    return null;
                }
                $lower = strtolower($path);
                if (str_ends_with($lower, '.svg')) {
                    return ['body' => floorplan_pdf_sanitize_svg_snippet($raw), 'is_svg' => true];
                }

                return ['body' => $raw, 'is_svg' => false];
            }

            if (preg_match('#^https?://#i', $svgRaw) === 1) {
                $body = floorplan_pdf_http_get_limited($svgRaw);
                if ($body === null) {
                    return null;
                }
                $looksSvg = str_contains(ltrim($body), '<svg') || preg_match('#\\.svg(\\?|$)#i', $svgRaw) === 1;

                return ['body' => $looksSvg ? floorplan_pdf_sanitize_svg_snippet($body) : $body, 'is_svg' => $looksSvg];
            }
        }

        if ($bsRaw === '') {
            return null;
        }

        $slug = floorplan_pdf_normalize_bootstrap_icon_slug($bsRaw);
        if ($slug === '') {
            return null;
        }

        $url  = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/' . rawurlencode($slug) . '.svg';
        $body = floorplan_pdf_http_get_limited($url);
        if ($body === null || ! str_contains(ltrim($body), '<svg')) {
            $body = null;
            // Instalación sin salida a CDN: iconos copiados bajo public/assets/…
            foreach ([
                FCPATH . 'assets/vendor/bootstrap-icons/icons/' . $slug . '.svg',
                FCPATH . 'assets/icons/bootstrap-icons/' . $slug . '.svg',
            ] as $rutaLocal) {
                if (! is_readable($rutaLocal)) {
                    continue;
                }
                $raw = @file_get_contents($rutaLocal);
                if (is_string($raw) && str_contains(ltrim($raw), '<svg')) {
                    $body = $raw;
                    break;
                }
            }
        }
        if ($body === null || ! str_contains(ltrim($body), '<svg')) {
            return null;
        }

        return ['body' => floorplan_pdf_sanitize_svg_snippet($body), 'is_svg' => true];
    }
}

if (! function_exists('floorplan_pdf_placement_icon_png_for_marker')) {
    /**
     * Icono como data URI (PNG raster o SVG) para <img> en el HTML del plano PDF.
     *
     * @param array<string, mixed> $meta
     */
    function floorplan_pdf_placement_icon_png_for_marker(array $meta, float $iconWNatural, float $iconHNatural): ?string
    {
        $p = floorplan_pdf_resolve_placement_icon_payload($meta);
        if ($p === null) {
            return null;
        }
        $tw = (int) max(24, min(384, ceil($iconWNatural)));
        $th = (int) max(24, min(384, ceil($iconHNatural)));

        return floorplan_pdf_icon_payload_to_png_data_uri($p['body'], $p['is_svg'], $tw, $th);
    }
}

if (! function_exists('floorplan_pdf_icon_size_natural_px')) {
    /**
     * Tamaño aproximado del icono en píxeles de imagen natural (coherente con scale ~28 px en lienzo × sx_n del plan_anchor).
     *
     * @param array<string, mixed> $meta
     *
     * @return array{0:float,1:float}
     */
    function floorplan_pdf_icon_size_natural_px(array $meta, int $nw, int $nh): array
    {
        $pa = $meta['plan_anchor'] ?? null;
        if (is_string($pa) && $pa !== '') {
            $d = json_decode($pa, true);
            $pa = is_array($d) ? $d : null;
        }

        $sxN = 1.0;
        $syN = 1.0;
        if (is_array($pa)) {
            $sxN = (float) ($pa['sx_n'] ?? 1.0);
            $syN = (float) ($pa['sy_n'] ?? $sxN);
            if (! is_finite($sxN) || $sxN <= 0) {
                $sxN = 1.0;
            }
            if (! is_finite($syN) || $syN <= 0) {
                $syN = $sxN;
            }
        }

        $sxN = max(0.15, min(10.0, $sxN));
        $syN = max(0.15, min(10.0, $syN));

        $iw = 28.0 * $sxN;
        $ih = 28.0 * $syN;

        $maxSide = max(72.0, min($nw, $nh) * 0.11);
        $iw      = max(18.0, min($maxSide, $iw));
        $ih      = max(18.0, min($maxSide, $ih));

        return [$iw, $ih];
    }
}

if (! function_exists('floorplan_pdf_marker_from_row')) {
    /**
     * Centro del marcador en píxeles de la imagen natural (o null si no se puede ubicar).
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed> $meta  Meta efectiva (p. ej. fusionada con catálogo equipo para icon_*).
     *
     * @return array{
     *     x:float,y:float,label:string,rotation:float,
     *     icon_uri:?string,icon_w:float,icon_h:float
     * }|null
     */
    function floorplan_pdf_marker_from_row(array $row, int $imgW, int $imgH, array $meta): ?array
    {
        $pa = $meta['plan_anchor'] ?? null;
        if (is_string($pa) && $pa !== '') {
            $d = json_decode($pa, true);
            $pa = is_array($d) ? $d : null;
        }

        $ix = null;
        $iy = null;
        if (is_array($pa) && isset($pa['ix'], $pa['iy']) && is_numeric($pa['ix']) && is_numeric($pa['iy'])) {
            $ix = (float) $pa['ix'];
            $iy = (float) $pa['iy'];
        } else {
            $px = (float) ($row['pos_x'] ?? 0);
            $py = (float) ($row['pos_y'] ?? 0);
            if ($px >= 0.0 && $px <= 1.0 && $py >= 0.0 && $py <= 1.0 && ($px > 0 || $py > 0)) {
                $ix = $px * $imgW;
                $iy = $py * $imgH;
            }
        }

        if ($ix === null || $iy === null || ! is_finite($ix) || ! is_finite($iy)) {
            return null;
        }

        $label = trim((string) ($row['label'] ?? ''));
        if ($label === '') {
            $label = trim((string) ($meta['equipo_name'] ?? ''));
        }
        if ($label === '') {
            $label = '·';
        }

        $rot = (float) ($row['rotation'] ?? 0);

        [$iw, $ih] = floorplan_pdf_icon_size_natural_px($meta, $imgW, $imgH);
        $iconUri   = floorplan_pdf_placement_icon_png_for_marker($meta, $iw, $ih);

        $pivotTop = isset($meta['placement_pivot']) && $meta['placement_pivot'] === 'top';

        return [
            'x'                => $ix,
            'y'                => $iy,
            'label'            => $label,
            'rotation'         => is_finite($rot) ? $rot : 0.0,
            'icon_uri'         => $iconUri,
            'icon_w'           => $iw,
            'icon_h'           => $ih,
            'placement_pivot'  => $pivotTop ? 'top' : '',
        ];
    }
}

if (! function_exists('floorplan_pdf_overlay_svg')) {
    /**
     * Solo capa de marcadores (mismo viewBox que la imagen del plano). El fondo va en HTML con `<img>`
     * porque Dompdf + php-svg-lib no pintan bien raster embebido en `<image>` dentro del SVG (p. ej. WebP).
     *
     * @param list<array{
     *     x:float,y:float,label:string,rotation:float,
     *     icon_uri:?string,icon_w:float,icon_h:float
     * }> $markers
     * @param array{stroke:string,fill:string,text:string}|null           $theme
     */
    function floorplan_pdf_overlay_svg(int $nw, int $nh, array $markers, ?array $theme = null): string
    {
        $nw    = max(2, $nw);
        $nh    = max(2, $nh);
        $theme = $theme ?? [
            'stroke' => '#2563eb',
            'fill'   => 'rgba(37,99,235,0.35)',
            'text'   => '#0f172a',
        ];

        $r = max(6.0, min(48.0, (float) $nw * 0.014));

        $parts   = [];
        $parts[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" class="floorplan-overlay" viewBox="0 0 %d %d" preserveAspectRatio="xMidYMid meet" style="position:absolute;left:0;top:0;width:100%%;height:100%%;">',
            $nw,
            $nh
        );

        $stroke = htmlspecialchars($theme['stroke'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $fill   = htmlspecialchars($theme['fill'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $tcol   = htmlspecialchars($theme['text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $parts[] = '<g stroke-linecap="round" stroke-linejoin="round">';

        foreach ($markers as $mk) {
            $cx = $mk['x'];
            $cy = $mk['y'];
            $deg = $mk['rotation'];
            $lab = htmlspecialchars(mb_strlen($mk['label']) > 42 ? mb_substr($mk['label'], 0, 39) . '…' : $mk['label'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $iconHref = isset($mk['icon_uri']) && is_string($mk['icon_uri']) ? $mk['icon_uri'] : '';
            $iconHref = trim($iconHref);
            $iw       = isset($mk['icon_w']) && is_numeric($mk['icon_w']) ? (float) $mk['icon_w'] : 36.0;
            $ih       = isset($mk['icon_h']) && is_numeric($mk['icon_h']) ? (float) $mk['icon_h'] : $iw;

            $pivotTop = isset($mk['placement_pivot']) && $mk['placement_pivot'] === 'top';

            $parts[] = sprintf(
                '<g transform="rotate(%.2f %.2f %.2f)">',
                $deg,
                $cx,
                $cy
            );

            $labelFont = (int) max(10.0, min(24.0, $nw / 72.0));

            if ($iconHref !== '') {
                $safeIcon = htmlspecialchars($iconHref, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $halfW    = $iw / 2;
                $halfH    = $ih / 2;
                /* Top: mismo ancla que el lienzo (centro‑superior); legacy: centro del icono. */
                if ($pivotTop) {
                    $imgX   = $cx - $halfW;
                    $imgY   = $cy;
                    $ellCx  = $cx;
                    $ellCy  = $cy + $halfH * 0.88;
                    $textPy = $cy + $ih + 12 + $labelFont * 0.35;
                } else {
                    $imgX   = $cx - $halfW;
                    $imgY   = $cy - $halfH;
                    $ellCx  = $cx;
                    $ellCy  = $cy;
                    $textPy = $cy + $halfH + 12 + $labelFont * 0.35;
                }
                /* Halo suave debajo del icono SVG (posición CCTV / Wi‑Fi) */
                $parts[] = sprintf(
                    '<ellipse cx="%.4f" cy="%.4f" rx="%.4f" ry="%.4f" fill="%s" stroke="%s" stroke-width="%.2f" opacity="0.55"/>',
                    $ellCx,
                    $ellCy,
                    max($halfW, $halfH) * 0.92,
                    max($halfW, $halfH) * 0.82,
                    $fill,
                    $stroke,
                    max(1.0, max($halfW, $halfH) * 0.04)
                );
                $parts[] = sprintf(
                    '<image href="%s" xlink:href="%s" x="%.4f" y="%.4f" width="%.4f" height="%.4f" preserveAspectRatio="xMidYMid meet"/>',
                    $safeIcon,
                    $safeIcon,
                    $imgX,
                    $imgY,
                    $iw,
                    $ih
                );
                $parts[] = sprintf(
                    '<text x="%.4f" y="%.4f" fill="%s" font-family="DejaVu Sans, sans-serif" font-size="%d" font-weight="bold" text-anchor="middle">%s</text>',
                    $cx,
                    $textPy,
                    $tcol,
                    $labelFont,
                    $lab
                );
            } else {
                $parts[] = sprintf(
                    '<circle cx="%.4f" cy="%.4f" r="%.4f" fill="%s" stroke="%s" stroke-width="%.2f"/>',
                    $cx,
                    $cy,
                    $r,
                    $fill,
                    $stroke,
                    max(1.5, $r * 0.12)
                );
                $parts[] = sprintf(
                    '<text x="%.4f" y="%.4f" fill="%s" font-family="DejaVu Sans, sans-serif" font-size="%d" font-weight="bold" text-anchor="middle">%s</text>',
                    $cx,
                    $cy + max(22.0, $r + 14.0),
                    $tcol,
                    $labelFont,
                    $lab
                );
            }
            $parts[] = '</g>';
        }
        $parts[] = '</g>';
        $parts[] = '</svg>';

        return implode('', $parts);
    }
}

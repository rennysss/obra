<?php

declare(strict_types=1);

/**
 * SVG frontal de rack 19" (EIA-310): 482,6 mm de ancho útil, 44,45 mm (1,75") por U.
 * Numeración U de abajo hacia arriba (U1 abajo). Cada hueco expone data-u / data-y / data-h para posicionar equipos.
 */
if (! function_exists('rack_mounted_fill_for_device')) {
    function rack_mounted_fill_for_device(string $deviceType): string
    {
        return '#ffffff';
    }
}

/**
 * URL usable en <image href="…"> del SVG del rack: archivo subido, URL remota .svg, o data URI si es SVG embebido.
 */
if (! function_exists('rack_equipo_icon_image_href')) {
    function rack_equipo_icon_image_href(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $raw) > 0) {
            return $raw;
        }
        if (preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\.(?:svg|png|jpe?g|webp)$#i', $raw) > 0) {
            return upload_url($raw);
        }
        if (str_contains($raw, '<svg')) {
            $clean = preg_replace('#<script\\b[^>]*>.*?</script>#is', '', $raw);
            if (! is_string($clean) || $clean === '') {
                $clean = $raw;
            }

            return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($clean);
        }

        return null;
    }
}

if (! function_exists('rack_generate_front_svg')) {
    function rack_generate_front_svg(int $unitCount, array $options = []): string
    {
        $unitCount = max(1, min(64, $unitCount));
        $title      = isset($options['title']) ? (string) $options['title'] : '';
        $safeTitle  = $title !== '' ? htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8') : '';
        $items      = isset($options['items']) && is_array($options['items']) ? $options['items'] : [];
        $pdfExport  = isset($options['pdf_export']) && $options['pdf_export'];
        $readOnly   = isset($options['read_only']) && $options['read_only'];

        // Unidades SVG: altura 1U = UH; ancho vano ≈ 19/1,75 × UH (misma escala que la altura por U).
        $UH       = 100;
        $openingW = (int) round((19 / 1.75) * $UH);
        $labelCol = 64;
        $railW    = 22;
        $rightPad = 32;
        $topPad   = 52;
        /* PDF: más margen inferior para leyenda de montaje */
        $botPad = 36 + ($pdfExport ? 52 : 0);
        $innerX   = $labelCol + $railW;
        $innerW   = $openingW;
        $railRx   = $innerX + $innerW;
        $W        = $railRx + $railW + $rightPad;
        $H        = $topPad + $unitCount * $UH + $botPad;

        $parts = [];
        $svgClass = $pdfExport
            ? 'rack-generated-svg rack-generated-svg--pdf'
            : ($readOnly ? 'rack-generated-svg rack-generated-svg--readonly' : 'rack-generated-svg');
        $parts[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" class="%s" role="img" aria-label="%s" data-rack-units="%d"%s>',
            $W,
            $H,
            $W,
            $H,
            htmlspecialchars($svgClass, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            $safeTitle !== '' ? $safeTitle : 'Rack 19 pulgadas',
            $unitCount,
            $pdfExport ? ' data-rack-export="pdf"' : ''
        );
        if ($safeTitle !== '') {
            $parts[] = '<title>' . $safeTitle . '</title>';
        }
        $parts[] = '<defs><style type="text/css"><![CDATA[';
        $parts[] = '.rack-gen__frame{fill:#e2e8f0;stroke:#94a3b8;stroke-width:2;}';
        $parts[] = '.rack-gen__rail{fill:#cbd5e1;stroke:#64748b;stroke-width:1;}';
        $parts[] = '.rack-gen__hole{fill:#475569;}';
        $parts[] = '.rack-gen__slot{fill:rgba(248,250,252,0.35);stroke:#94a3b8;stroke-width:0.75;}';
        $parts[] = '.rack-gen__slot:hover{fill:rgba(59,130,246,0.08);}';
        $parts[] = '.rack-gen__divider{stroke:#cbd5e1;stroke-width:1;}';
        $parts[] = '.rack-gen__u-label{fill:#475569;font-family:system-ui,-apple-system,sans-serif;font-size:22px;font-weight:600;}';
        $parts[] = '.rack-gen__hdr{fill:#0f172a;font-family:system-ui,-apple-system,sans-serif;font-size:20px;font-weight:600;}';
        $parts[] = '.rack-mounted__face{stroke:#0f172a;stroke-width:1.5;filter:drop-shadow(0 1px 2px rgba(0,0,0,.2));}';
        $parts[] = '.rack-mounted__img{pointer-events:none;}';
        $parts[] = '.rack-mounted__label{fill:#0f172a;font-family:system-ui,-apple-system,sans-serif;font-size:15px;font-weight:600;pointer-events:none;text-shadow:none;}';
        if ($pdfExport) {
            $parts[] = '.rack-gen__u-label{fill:#0f172a;font-family:Helvetica,Arial,sans-serif;font-size:24px;font-weight:700;}';
            $parts[] = '.rack-gen__hdr{font-family:Helvetica,Arial,sans-serif;font-size:19px;}';
            $parts[] = '.rack-mounted__face{filter:none;stroke-width:2;}';
            $parts[] = '.rack-mounted__label{font-family:Helvetica,Arial,sans-serif;font-size:16px;font-weight:700;text-shadow:none;}';
            $parts[] = '.rack-pdf-legend{fill:#1e293b;font-family:Helvetica,Arial,sans-serif;font-size:13px;}';
            $parts[] = '.rack-mounted__pdf-u{fill:#fef9c3;font-family:Helvetica,Arial,sans-serif;font-size:14px;font-weight:700;stroke:#0f172a;stroke-width:0.4px;paint-order:stroke fill;}';
        }
        if ($readOnly || $pdfExport) {
            $parts[] = '.rack-mounted-item{cursor:default;touch-action:auto;pointer-events:none;}';
        } else {
            $parts[] = '.rack-mounted-item{cursor:grab;touch-action:none;}';
            $parts[] = '.rack-mounted-item:active{cursor:grabbing;}';
            $parts[] = '.rack-mounted-item--selected .rack-mounted__face{stroke:#111111;stroke-width:2.5px;}';
            $parts[] = '.rack-mounted-item__delete{visibility:hidden;pointer-events:none;}';
            $parts[] = '.rack-mounted-item--selected .rack-mounted-item__delete{visibility:visible;pointer-events:all;cursor:pointer;}';
            $parts[] = '.rack-mounted-item__delete-bg{fill:rgba(254,242,242,.96);stroke:#fecaca;stroke-width:1;}';
            $parts[] = '.rack-mounted-item--selected .rack-mounted-item__delete:hover .rack-mounted-item__delete-bg{fill:#fee2e2;stroke:#f87171;}';
            $parts[] = '.rack-mounted-item__delete-ico path,.rack-mounted-item__delete-ico polyline,.rack-mounted-item__delete-ico line{fill:none;stroke:#b91c1c;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;}';
            $parts[] = '.rack-mounted-item__resize{visibility:hidden;pointer-events:none;}';
            $parts[] = '.rack-mounted-item--selected .rack-mounted-item__resize{visibility:visible;pointer-events:all;cursor:ns-resize;}';
            $parts[] = '.rack-mounted-item__resize-bg{fill:rgba(241,245,249,.96);stroke:#64748b;stroke-width:1;}';
            $parts[] = '.rack-mounted-item--selected .rack-mounted-item__resize:hover .rack-mounted-item__resize-bg{fill:#e2e8f0;stroke:#475569;}';
            $parts[] = '.rack-mounted-item__resize-grip{stroke:#334155;stroke-width:2.2;stroke-linecap:round;}';
        }
        $parts[] = ']]></style></defs>';

        // Marco exterior (cabinete)
        $parts[] = sprintf(
            '<rect class="rack-gen__frame" x="18" y="6" rx="8" width="%d" height="%d"/>',
            $W - 36,
            $H - 12
        );

        // Rieles con perforación aproximada (3 agujeros por U, espaciado tipo EIA)
        $holeR = 3.2;
        for ($side = 0; $side < 2; ++$side) {
            $rx = $side === 0 ? $labelCol : $railRx;
            $parts[] = sprintf(
                '<rect class="rack-gen__rail" x="%d" y="%d" width="%d" height="%d"/>',
                $rx,
                $topPad,
                $railW,
                $unitCount * $UH
            );
            for ($s = 1; $s <= $unitCount; ++$s) {
                $slotTop = $H - $botPad - $s * $UH;
                $centers = [$slotTop + 0.25 * $UH, $slotTop + 0.5 * $UH, $slotTop + 0.75 * $UH];
                foreach ($centers as $cy) {
                    $hx = $rx + $railW / 2;
                    $parts[] = sprintf('<circle class="rack-gen__hole" cx="%.2f" cy="%.2f" r="%.1f"/>', $hx, $cy, $holeR);
                }
            }
        }

        // Vano interior (fondo)
        $parts[] = sprintf(
            '<rect fill="#f8fafc" stroke="#64748b" stroke-width="1" x="%d" y="%d" width="%d" height="%d"/>',
            $innerX,
            $topPad,
            $innerW,
            $unitCount * $UH
        );

        // Líneas horizontales entre U
        for ($i = 0; $i <= $unitCount; ++$i) {
            $y = $topPad + $i * $UH;
            $parts[] = sprintf(
                '<line class="rack-gen__divider" x1="%d" y1="%d" x2="%d" y2="%d"/>',
                $innerX,
                $y,
                $innerX + $innerW,
                $y
            );
        }

        // Huecos U (U1 abajo) + etiquetas
        $parts[] = '<g id="rack-u-slots">';
        for ($s = 1; $s <= $unitCount; ++$s) {
            $yTop = $H - $botPad - $s * $UH;
            $parts[] = sprintf(
                '<g id="rack-slot-u-%d" class="rack-u-slot" data-u="%d" data-y-top="%.4f" data-y-bottom="%.4f" data-h="%.4f" data-inner-x="%d" data-inner-w="%d">',
                $s,
                $s,
                $yTop,
                $yTop + $UH,
                (float) $UH,
                $innerX,
                $innerW
            );
            $parts[] = sprintf(
                '<rect class="rack-gen__slot" x="%d" y="%.4f" width="%d" height="%.4f"/>',
                $innerX,
                $yTop,
                $innerW,
                (float) $UH
            );
            $parts[] = '</g>';

            $labelY = $yTop + $UH / 2 + 7;
            $parts[] = sprintf(
                '<text class="rack-gen__u-label" text-anchor="end" x="%d" y="%.1f">%d</text>',
                $labelCol - 10,
                $labelY,
                $s
            );
        }
        $parts[] = '</g>';

        if ($safeTitle !== '') {
            $parts[] = sprintf(
                '<text class="rack-gen__hdr" x="%d" y="34">%s · %dU 19&quot;</text>',
                $innerX,
                $safeTitle,
                $unitCount
            );
        } else {
            $parts[] = sprintf(
                '<text class="rack-gen__hdr" x="%d" y="34">Rack 19&quot; · %dU</text>',
                $innerX,
                $unitCount
            );
        }

        if ($items !== []) {
            $parts[] = '<g id="rack-mounted-equipment">';
            foreach ($items as $it) {
                if (! is_array($it)) {
                    continue;
                }
                $u = (int) ($it['u_position'] ?? 0);
                if ($u < 1 || $u > $unitCount) {
                    continue;
                }
                $rid   = (int) ($it['id'] ?? 0);
                $lbl   = trim((string) ($it['label'] ?? ''));
                $dtype = (string) ($it['device_type'] ?? 'otro');
                $fill  = rack_mounted_fill_for_device($dtype);
                $safeL = $lbl !== '' ? htmlspecialchars($lbl, ENT_XML1 | ENT_QUOTES, 'UTF-8') : 'Equipo';
                $del   = trim((string) ($it['delete_url'] ?? ''));
                $safeDel = $del !== '' ? htmlspecialchars($del, ENT_XML1 | ENT_QUOTES, 'UTF-8') : '';
                $rsz   = trim((string) ($it['resize_url'] ?? ''));
                $safeRsz = $rsz !== '' ? htmlspecialchars($rsz, ENT_XML1 | ENT_QUOTES, 'UTF-8') : '';
                $iconRaw = trim((string) ($it['equipo_icon_svg'] ?? ''));
                $iconHref = rack_equipo_icon_image_href($iconRaw);
                $spanU = max(1, (int) ($it['u_height'] ?? 1));
                $bottomU = $u - $spanU + 1;
                if ($bottomU < 1) {
                    $spanU   = $u;
                    $bottomU = 1;
                }
                $yTop  = $H - $botPad - $u * $UH;
                $ix    = $innerX + 5;
                $iy    = $yTop + 5;
                $iw    = $innerW - 10;
                $ih    = $spanU * $UH - 10;
                $imgPadTop = $pdfExport ? 26.0 : 6.0;
                $imgPad    = 6.0;
                $attrs = sprintf(' data-u-height="%d"', $spanU);
                if (! $readOnly && $safeDel !== '') {
                    $attrs .= ' data-delete-url="' . $safeDel . '"';
                }
                if (! $readOnly && $safeRsz !== '') {
                    $attrs .= ' data-resize-url="' . $safeRsz . '"';
                }
                $parts[] = sprintf(
                    '<g class="rack-mounted-item" id="rack-mounted-%d" data-rack-item-id="%d" data-u="%d"%s role="img" aria-label="%s">',
                    $rid > 0 ? $rid : $u,
                    $rid,
                    $u,
                    $attrs,
                    $safeL
                );
                $parts[] = sprintf(
                    '<rect class="rack-mounted__face" x="%.2f" y="%.2f" width="%.2f" height="%.2f" rx="5" fill="%s"/>',
                    $ix,
                    $iy,
                    $iw,
                    $ih,
                    $fill
                );
                if ($pdfExport) {
                    $badge = $spanU > 1 ? sprintf('U%d – U%d (%dU)', $bottomU, $u, $spanU) : sprintf('U%d (1U)', $u);
                    $parts[] = sprintf(
                        '<text class="rack-mounted__pdf-u" x="%.2f" y="%.2f" text-anchor="middle">%s</text>',
                        $innerX + $innerW / 2,
                        $iy + 19.0,
                        htmlspecialchars($badge, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    );
                }
                if ($iconHref !== null) {
                    $safeHref = htmlspecialchars($iconHref, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $labelH   = 22.0;
                    $imgH     = max(8.0, $ih - $imgPadTop - $imgPad - $labelH);
                    $parts[]  = sprintf(
                        '<image class="rack-mounted__img" href="%s" x="%.2f" y="%.2f" width="%.2f" height="%.2f" preserveAspectRatio="xMidYMid meet"/>',
                        $safeHref,
                        $ix + $imgPad,
                        $iy + $imgPadTop,
                        $iw - 2 * $imgPad,
                        $imgH
                    );
                }
                $line = mb_strlen($lbl) > 20 ? (mb_substr($lbl, 0, 18) . '…') : $lbl;
                if ($line === '') {
                    $line = $dtype;
                }
                $safeLine = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $parts[] = sprintf(
                    '<text class="rack-mounted__label" x="%.2f" y="%.2f" text-anchor="middle">%s</text>',
                    $innerX + $innerW / 2,
                    $yTop + $spanU * $UH - 14,
                    $safeLine
                );
                if (! $readOnly && $safeRsz !== '') {
                    $rw = 56.0;
                    $rh = 16.0;
                    $rx = $ix + ($iw - $rw) / 2;
                    $ry = $iy + $ih - $rh - 4;
                    $parts[] = sprintf(
                        '<g class="rack-mounted-item__resize" role="separator" aria-orientation="vertical" aria-label="Arrastra para cambiar altura en U" transform="translate(%.2f %.2f)">',
                        $rx,
                        $ry
                    );
                    $parts[] = sprintf(
                        '<rect class="rack-mounted-item__resize-bg" x="0.5" y="0.5" width="%.2f" height="%.2f" rx="5"/>',
                        $rw - 1,
                        $rh - 1
                    );
                    $parts[] = '<path class="rack-mounted-item__resize-grip" fill="none" d="M18 5v10M24 5v10M30 5v10"/>';
                    $parts[] = '</g>';
                }
                if (! $readOnly && $safeDel !== '') {
                    $delBtn = 40.0;
                    $delPad = 6.0;
                    $dx     = $ix + $iw - $delBtn - $delPad;
                    $dy     = $iy + $delPad;
                    $parts[] = sprintf(
                        '<g class="rack-mounted-item__delete" role="button" focusable="true" tabindex="0" aria-label="Quitar del rack" transform="translate(%.2f %.2f)">',
                        $dx,
                        $dy
                    );
                    $parts[] = sprintf(
                        '<rect class="rack-mounted-item__delete-bg" x="0.5" y="0.5" width="%.2f" height="%.2f" rx="9"/>',
                        $delBtn - 1,
                        $delBtn - 1
                    );
                    $parts[] = '<g class="rack-mounted-item__delete-ico" transform="translate(8,7)">';
                    $parts[] = '<polyline points="3 6 5 6 21 6"/>';
                    $parts[] = '<path d="M19 6v14a2 2 0 0 1 -2 2H7a2 2 0 0 1 -2 -2V6m3 0V4a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2"/>';
                    $parts[] = '<line x1="10" y1="11" x2="10" y2="17"/>';
                    $parts[] = '<line x1="14" y1="11" x2="14" y2="17"/>';
                    $parts[] = '</g>';
                    $parts[] = '</g>';
                }
                $parts[] = '</g>';
            }
            $parts[] = '</g>';
        }

        if ($pdfExport) {
            $legY1 = $topPad + $unitCount * $UH + 13;
            $legY2 = $legY1 + 16;
            $legU  = 'Numeración U (columna izquierda): U1 = pie del rack; el número aumenta hacia la parte superior.';
            $parts[] = sprintf(
                '<text class="rack-pdf-legend" x="%d" y="%.1f">%s</text>',
                20,
                $legY1,
                htmlspecialchars($legU, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            );
            if ($items !== []) {
                $legB = 'Montaje: cada bloque muestra la posición ocupada en U (ej. U35–U37 = franja de 3U desde la base hasta arriba de ese equipo).';
                $parts[] = sprintf(
                    '<text class="rack-pdf-legend" x="%d" y="%.1f">%s</text>',
                    20,
                    $legY2,
                    htmlspecialchars($legB, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                );
            }
        }

        $parts[] = '</svg>';

        return implode('', $parts);
    }
}

if (! function_exists('rack_svg_inline_upload_images_for_pdf')) {
    /**
     * Dompdf suele tener isRemoteEnabled=false: convierte iconos locales uploads/equipo-icons en data URI.
     */
    function rack_svg_inline_upload_images_for_pdf(string $svg): string
    {
        return (string) preg_replace_callback(
            '#(<image\\b[^>]*\\bhref=")([^"]+)(")#i',
            static function (array $m): string {
                $href = $m[2];
                $rel  = '';

                if (preg_match('#^https?://#i', $href) === 1) {
                    $path = parse_url($href, PHP_URL_PATH);
                    if (! is_string($path) || $path === '') {
                        return $m[0];
                    }
                    $path = rawurldecode($path);
                    if (preg_match('#/(uploads/equipo-icons/[a-zA-Z0-9._-]+\\.(?:svg|png|jpe?g|webp))$#i', $path, $g)) {
                        $rel = $g[1];
                    }
                } elseif (preg_match('#^uploads/equipo-icons/[a-zA-Z0-9._-]+\\.(?:svg|png|jpe?g|webp)$#i', $href) === 1) {
                    $rel = $href;
                }

                if ($rel === '') {
                    return $m[0];
                }

                $file = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
                if (! is_readable($file)) {
                    return $m[0];
                }

                $raw = @file_get_contents($file);
                if ($raw === false || $raw === '') {
                    return $m[0];
                }

                $lower = strtolower($file);
                if (str_ends_with($lower, '.svg')) {
                    $data = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($raw);

                    return $m[1] . htmlspecialchars($data, ENT_XML1 | ENT_QUOTES, 'UTF-8') . $m[3];
                }

                if (str_ends_with($lower, '.webp') && function_exists('imagecreatefromwebp')) {
                    $im = @imagecreatefromwebp($file);
                    if ($im !== false) {
                        ob_start();
                        imagepng($im);
                        imagedestroy($im);
                        $png = ob_get_clean();
                        if ($png !== false && $png !== '') {
                            $data = 'data:image/png;base64,' . base64_encode($png);

                            return $m[1] . htmlspecialchars($data, ENT_XML1 | ENT_QUOTES, 'UTF-8') . $m[3];
                        }
                    }
                }

                $mime = @mime_content_type($file) ?: 'application/octet-stream';
                $data = 'data:' . $mime . ';base64,' . base64_encode($raw);

                return $m[1] . htmlspecialchars($data, ENT_XML1 | ENT_QUOTES, 'UTF-8') . $m[3];
            },
            $svg
        );
    }
}

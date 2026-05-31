<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\EquipoModel;
use App\Models\PlanPlacementModel;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Genera un PDF multipágina con resumen del proyecto (Dompdf).
 * Hoja 1: portada.
 * Hoja 2: plano sector equipos de red (iconos sobre el plano, sin etiquetas).
 * Hojas 3–4: Wi-Fi y CCTV (igual). Todo en A4 horizontal; sin hoja adicional de rack.
 */
class ProjectExportPdf
{
    /**
     * @param array<string, mixed> $project
     */
    public function generate(array $project): string
    {
        $pid = (int) ($project['id'] ?? 0);
        if ($pid < 1) {
            throw new \InvalidArgumentException('Proyecto inválido.');
        }

        helper(['floorplan_pdf']);

        $planRows = model(PlanPlacementModel::class)
            ->where('project_id', $pid)
            ->orderBy('id', 'ASC')
            ->findAll(300);

        $raster       = floorplan_pdf_load_raster(isset($project['floorplan_file']) ? (string) $project['floorplan_file'] : null);
        $planNetwork  = $this->filterPlanNetwork($planRows);
        $planWifi     = $this->filterPlanWifi($planRows);
        $planCctv     = $this->filterPlanCctv($planRows);

        $cellsNetwork     = [];
        $cellsWifi        = [];
        $cellsCctv        = [];
        $planFloorDataUri = '';
        $planFloorW       = 0;
        $planFloorH       = 0;
        $mkRed            = 0;
        $mkWifi           = 0;
        $mkCctv           = 0;
        if ($raster !== null) {
            $planFloorDataUri = $raster['data_uri'];
            $planFloorW       = $raster['w'];
            $planFloorH       = $raster['h'];
            $equipoByIdFloor  = $this->loadEquiposByIdForPlacements(array_merge($planNetwork, $planWifi, $planCctv));
            $markNet          = $this->markersForRaster($planNetwork, $raster['w'], $raster['h'], $equipoByIdFloor);
            $markWi           = $this->markersForRaster($planWifi, $raster['w'], $raster['h'], $equipoByIdFloor);
            $markCtv          = $this->markersForRaster($planCctv, $raster['w'], $raster['h'], $equipoByIdFloor);
            $mkRed   = count($markNet);
            $mkWifi  = count($markWi);
            $mkCctv  = count($markCtv);
            $cellsNetwork = floorplan_pdf_markers_dompdf_cells(
                $markNet,
                $raster['w'],
                $raster['h'],
                ['stroke' => '#1d4ed8', 'fill' => 'rgba(29,78,216,0.28)']
            );
            $cellsWifi = floorplan_pdf_markers_dompdf_cells(
                $markWi,
                $raster['w'],
                $raster['h'],
                ['stroke' => '#047857', 'fill' => 'rgba(4,120,87,0.30)']
            );
            $cellsCctv = floorplan_pdf_markers_dompdf_cells(
                $markCtv,
                $raster['w'],
                $raster['h'],
                ['stroke' => '#6d28d9', 'fill' => 'rgba(109,40,217,0.28)']
            );
        }

        $generatedAt = date('d/m/Y H:i');

        $viewBase = [
            'project'        => $project,
            'logoCoverDataUri' => $this->buildCoverLogoDataUri(),
            'pdfCoverRevision' => '1.1',
            'generatedAt'    => $generatedAt,
            'hasFloorplan'     => $raster !== null,
            'planFloorDataUri' => $planFloorDataUri,
            'planFloorW'       => $planFloorW,
            'planFloorH'       => $planFloorH,
            'planMarkersPdfNetwork' => $cellsNetwork,
            'planMarkersPdfWifi'    => $cellsWifi,
            'planMarkersPdfCctv'    => $cellsCctv,
            'planCountRed'   => count($planNetwork),
            'planCountWifi'  => count($planWifi),
            'planCountCctv'  => count($planCctv),
            'planMarkerRed'  => $mkRed,
            'planMarkerWifi' => $mkWifi,
            'planMarkerCctv' => $mkCctv,
        ];

        $htmlMain = view('projects/pdf/document', $viewBase);

        $options = new Options();
        $options->setChroot([FCPATH, WRITEPATH]);
        $options->set('defaultFont', 'Helvetica');
        $options->set('isRemoteEnabled', false);

        $domMain = new Dompdf($options);
        $domMain->loadHtml($htmlMain, 'UTF-8');
        $domMain->setPaper('A4', 'landscape');
        $domMain->render();
        $pdfMain = $domMain->output();
        if (! is_string($pdfMain) || $pdfMain === '') {
            throw new \RuntimeException('No se pudo generar el PDF principal.');
        }

        return $pdfMain;
    }

    /**
     * @param list<array<string, mixed>>           $rows
     * @param array<int, array<string, mixed>>     $equipoById
     *
     * @return list<array<string, mixed>>
     */
    private function markersForRaster(array $rows, int $w, int $h, array $equipoById): array
    {
        $markers = [];
        foreach ($rows as $row) {
            $meta = $this->floorplanMetaMergedWithEquipo($row, $equipoById);
            $m    = floorplan_pdf_marker_from_row($row, $w, $h, $meta);
            if ($m !== null) {
                $markers[] = $m;
            }
        }

        return $markers;
    }

    /**
     * Iconos en meta + catálogo equipo (mismo criterio que si el front rellenara desde equipoCatalogRow).
     *
     * @param array<string, mixed>             $row
     * @param array<int, array<string, mixed>> $equipoById
     *
     * @return array<string, mixed>
     */
    private function floorplanMetaMergedWithEquipo(array $row, array $equipoById): array
    {
        $meta = floorplan_pdf_normalize_meta($row['meta'] ?? null);
        $it   = (string) ($row['item_type'] ?? '');
        if (! in_array($it, ['equipo', 'equipo_instalacion'], true)) {
            return $meta;
        }
        $eid = (int) ($meta['equipo_id'] ?? 0);
        if ($eid < 1 || ! isset($equipoById[$eid])) {
            return $meta;
        }
        $eq = $equipoById[$eid];
        if (trim((string) ($meta['equipo_icon_svg'] ?? '')) === '' && trim((string) ($eq['icon_svg'] ?? '')) !== '') {
            $meta['equipo_icon_svg'] = trim((string) $eq['icon_svg']);
        }
        if (trim((string) ($meta['equipo_icon_bootstrap'] ?? '')) === '' && trim((string) ($eq['icon_bootstrap'] ?? '')) !== '') {
            $meta['equipo_icon_bootstrap'] = trim((string) $eq['icon_bootstrap']);
        }

        return $meta;
    }

    /**
     * Equipos referenciados por colocaciones (red / Wi‑Fi / CCTV) para resolver iconos en PDF.
     *
     * @param list<array<string, mixed>>       $rows
     * @return array<int, array<string, mixed>>
     */
    private function loadEquiposByIdForPlacements(array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) {
            if (! in_array((string) ($r['item_type'] ?? ''), ['equipo', 'equipo_instalacion'], true)) {
                continue;
            }
            $m   = floorplan_pdf_normalize_meta($r['meta'] ?? null);
            $eid = (int) ($m['equipo_id'] ?? 0);
            if ($eid > 0) {
                $ids[] = $eid;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $map = [];
        foreach (model(EquipoModel::class)->whereIn('id', $ids)->findAll() as $eqRow) {
            $id = (int) ($eqRow['id'] ?? 0);
            if ($id > 0) {
                $map[$id] = $eqRow;
            }
        }

        return $map;
    }

    /**
     * @param list<array<string, mixed>> $planRows
     *
     * @return list<array<string, mixed>>
     */
    private function filterPlanNetwork(array $planRows): array
    {
        $out = [];
        foreach ($planRows as $r) {
            if (($r['item_type'] ?? '') !== 'equipo') {
                continue;
            }
            $m = floorplan_pdf_normalize_meta($r['meta'] ?? null);
            if ((int) ($m['equipo_is_repetidor'] ?? 0) === 1) {
                continue;
            }
            $out[] = $r;
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $planRows
     *
     * @return list<array<string, mixed>>
     */
    private function filterPlanWifi(array $planRows): array
    {
        $out = [];
        foreach ($planRows as $r) {
            if (($r['item_type'] ?? '') !== 'equipo') {
                continue;
            }
            $m = floorplan_pdf_normalize_meta($r['meta'] ?? null);
            if ((int) ($m['equipo_is_repetidor'] ?? 0) !== 1) {
                continue;
            }
            $out[] = $r;
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $planRows
     *
     * @return list<array<string, mixed>>
     */
    private function filterPlanCctv(array $planRows): array
    {
        $out = [];
        foreach ($planRows as $r) {
            if (($r['item_type'] ?? '') !== 'equipo_instalacion') {
                continue;
            }
            $m = floorplan_pdf_normalize_meta($r['meta'] ?? null);
            if ((int) ($m['equipo_is_cctv'] ?? 0) !== 1) {
                continue;
            }
            $out[] = $r;
        }

        return $out;
    }

    /**
     * Logo de portada PDF: prioridad `public/images/public/logo.svg`, luego `assets/img/logo.svg`,
     * luego recursos legacy `assets/pdf/logo-mg.*`.
     */
    private function buildCoverLogoDataUri(): string
    {
        $candidates = [
            [FCPATH . 'images/public/logo.svg', 'image/svg+xml'],
            [FCPATH . 'assets/img/logo.svg', 'image/svg+xml'],
            [FCPATH . 'assets/pdf/logo-mg.svg', 'image/svg+xml'],
            [FCPATH . 'assets/pdf/logo-mg.png', 'image/png'],
        ];
        foreach ($candidates as [$path, $mime]) {
            if (! is_readable($path)) {
                continue;
            }
            $raw = @file_get_contents($path);
            if ($raw === false || $raw === '') {
                continue;
            }
            if ($mime === 'image/svg+xml') {
                return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($raw);
            }

            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }

        $fallback = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 56 22"><text x="1" y="17" fill="#ffffff" font-size="14" font-weight="bold" font-family="DejaVu Sans,sans-serif">MG</text></svg>
SVG;

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($fallback);
    }
}
